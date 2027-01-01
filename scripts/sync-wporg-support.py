#!/usr/bin/env python3
"""Sync WordPress.org plugin support forums with GitHub Issues."""

from __future__ import annotations

import argparse
import html
import json
import os
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
from html.parser import HTMLParser
from pathlib import Path
from typing import Callable

TOPIC_MARKER_RE = re.compile(r"<!--\s*wporg-topic:(\S+?)\s*-->")
REPLY_MARKER_RE = re.compile(r"<!--\s*wporg-reply:(\S+?)\s*-->")
TOPIC_URL_RE = re.compile(r"https?://wordpress\.org/support/topic/[a-zA-Z0-9_-]+/?")
PLUGIN_PREFIX_RE = re.compile(r"^\[[^\]]+\]\s*")
REPLIES_HEADER_RE = re.compile(r"^\s*Replies:\s*\d+\s*\n+", re.IGNORECASE)
RESOLVED_RE = re.compile(
    r'<li[^>]*class="[^"]*\btopic-resolved\b[^"]*"[^>]*>\s*Status:\s*(not\s+resolved|resolved)\s*</li>',
    re.IGNORECASE,
)

USER_AGENT = "vanpariyar-wordpress-plugins-sync/1.0 (+https://github.com/vanpariyar/wordpress-plugins)"
DC_NS = "{http://purl.org/dc/elements/1.1/}"
DEFAULT_ASSIGNEE = "vanpariyar"
DEFAULT_PLUGINS_CONFIG = Path(__file__).resolve().parent.parent / ".github" / "wporg-plugins.json"


class _HTMLToMarkdown(HTMLParser):
    """Minimal HTML-to-text/markdown converter for WordPress.org forum posts."""

    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.parts: list[str] = []
        self._href: str | None = None
        self._link_text: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        tag = tag.lower()
        if tag == "a":
            href = dict(attrs).get("href")
            if href and href.startswith(("http://", "https://")):
                self._href = href
                self._link_text = []
        elif tag == "br":
            self._append("\n")
        elif tag == "li":
            self._append("\n- ")
        elif tag in ("pre", "blockquote"):
            self._append("\n")

    def handle_endtag(self, tag: str) -> None:
        tag = tag.lower()
        if tag == "a" and self._href is not None:
            text = "".join(self._link_text).strip()
            href = self._href
            self._href = None
            self._link_text = []
            if text and text != href:
                self.parts.append(f"[{text}]({href})")
            else:
                self.parts.append(href)
        elif tag in ("p", "div", "pre", "blockquote", "ul", "ol", "h1", "h2", "h3", "h4"):
            self._append("\n\n")

    def handle_data(self, data: str) -> None:
        self._append(data)

    def _append(self, text: str) -> None:
        if self._href is not None:
            self._link_text.append(text)
        else:
            self.parts.append(text)

    def get_text(self) -> str:
        text = "".join(self.parts)
        text = re.sub(r"[ \t]+\n", "\n", text)
        text = re.sub(r"\n{3,}", "\n\n", text)
        return text.strip()


def normalize_topic_url(url: str) -> str:
    parsed = urllib.parse.urlparse(url.strip())
    path = parsed.path.rstrip("/") + "/"
    return f"https://wordpress.org{path}"


def strip_plugin_prefix(title: str) -> str:
    return PLUGIN_PREFIX_RE.sub("", html.unescape(title).strip()).strip()


def html_to_text(raw_html: str) -> str:
    parser = _HTMLToMarkdown()
    parser.feed(raw_html or "")
    parser.close()
    text = parser.get_text()
    return REPLIES_HEADER_RE.sub("", text).strip()


def parse_rss_items(xml_text: str) -> list[dict[str, str]]:
    root = ET.fromstring(xml_text)
    items: list[dict[str, str]] = []
    for node in root.findall("./channel/item"):
        items.append(
            {
                "guid": (node.findtext("guid") or "").strip(),
                "title": html.unescape(node.findtext("title") or "").strip(),
                "link": (node.findtext("link") or "").strip(),
                "pub_date": (node.findtext("pubDate") or "").strip(),
                "creator": html.unescape(node.findtext(f"{DC_NS}creator") or "").strip(),
                "description": node.findtext("description") or "",
            }
        )
    return items


def is_topic_resolved(topic_html: str) -> bool | None:
    match = RESOLVED_RE.search(topic_html)
    if not match:
        return None
    status = re.sub(r"\s+", " ", match.group(1).strip().lower())
    return status == "resolved"


def format_issue_body(slug: str, item: dict[str, str], topic_url: str) -> str:
    body = html_to_text(item["description"]) or "_No description provided._"
    author = item["creator"] or "Unknown"
    pub_date = item["pub_date"] or "Unknown"
    return (
        f"<!-- wporg-topic:{topic_url} -->\n"
        f"**Plugin:** `{slug}`\n"
        f"**WordPress.org Topic:** {topic_url}\n"
        f"**Author:** {author}\n"
        f"**Date:** {pub_date}\n\n"
        f"---\n\n"
        f"{body}\n"
    )


def format_reply_body(reply: dict[str, str]) -> str:
    guid = reply["guid"] or reply["link"]
    link = reply["link"] or guid
    author = reply["creator"] or "Unknown"
    pub_date = reply["pub_date"] or "Unknown"
    body = html_to_text(reply["description"]) or "_No content._"
    return (
        f"<!-- wporg-reply:{guid} -->\n"
        f"**New reply on WordPress.org** by **{author}** ({pub_date}) — [View reply]({link})\n\n"
        f"{body}\n"
    )


def index_issues(issues: list[dict]) -> tuple[dict[str, dict], dict[str, dict]]:
    """Return (all_by_topic_url, managed_open_by_topic_url)."""
    all_by_url: dict[str, dict] = {}
    managed_open: dict[str, dict] = {}

    for issue in issues:
        if "pull_request" in issue:
            continue
        body = issue.get("body") or ""
        marker = TOPIC_MARKER_RE.search(body)
        if marker:
            url = normalize_topic_url(marker.group(1))
            all_by_url[url] = issue
            if issue.get("state") == "open":
                managed_open[url] = issue
            continue
        for match in TOPIC_URL_RE.findall(body):
            url = normalize_topic_url(match)
            all_by_url.setdefault(url, issue)

    return all_by_url, managed_open


def fetch_url(url: str, timeout: int = 20) -> str:
    req = urllib.request.Request(url, headers={"User-Agent": USER_AGENT})
    with urllib.request.urlopen(req, timeout=timeout) as resp:
        return resp.read().decode("utf-8", errors="replace")


class GitHubClient:
    def __init__(self, repo: str, token: str) -> None:
        self.base = f"https://api.github.com/repos/{repo}"
        self.token = token

    def _request(self, method: str, path: str, payload: dict | None = None) -> dict | list:
        data = json.dumps(payload).encode("utf-8") if payload is not None else None
        req = urllib.request.Request(
            f"{self.base}{path}",
            data=data,
            method=method,
            headers={
                "Accept": "application/vnd.github+json",
                "Authorization": f"Bearer {self.token}",
                "Content-Type": "application/json",
                "User-Agent": USER_AGENT,
                "X-GitHub-Api-Version": "2022-11-28",
            },
        )
        with urllib.request.urlopen(req, timeout=20) as resp:
            raw = resp.read().decode("utf-8")
            return json.loads(raw) if raw else {}

    def _paginate(self, path: str) -> list[dict]:
        results: list[dict] = []
        page = 1
        sep = "&" if "?" in path else "?"
        while True:
            batch = self._request("GET", f"{path}{sep}per_page=100&page={page}")
            if not isinstance(batch, list) or not batch:
                break
            results.extend(batch)
            if len(batch) < 100:
                break
            page += 1
        return results

    def list_issues(self) -> list[dict]:
        return self._paginate("/issues?state=all")

    def list_comments(self, number: int) -> list[dict]:
        return self._paginate(f"/issues/{number}/comments")

    def create_issue(self, title: str, body: str, assignee: str) -> dict:
        return self._request("POST", "/issues", {"title": title, "body": body, "assignees": [assignee]})  # type: ignore[return-value]

    def create_comment(self, number: int, body: str) -> dict:
        return self._request("POST", f"/issues/{number}/comments", {"body": body})  # type: ignore[return-value]

    def close_issue(self, number: int) -> dict:
        return self._request("PATCH", f"/issues/{number}", {"state": "closed", "state_reason": "completed"})  # type: ignore[return-value]


def load_plugin_slugs(config_path: Path) -> list[str]:
    data = json.loads(config_path.read_text(encoding="utf-8"))
    return list(data.keys())


def _sync_replies(
    gh: GitHubClient,
    issue_number: int,
    topic_url: str,
    fetch: Callable[[str], str],
    dry_run: bool,
) -> int:
    comments = gh.list_comments(issue_number)
    seen_guids = {
        match.group(1)
        for comment in comments
        for match in REPLY_MARKER_RE.finditer(comment.get("body") or "")
    }
    feed_items = parse_rss_items(fetch(f"{topic_url}feed/"))
    posted = 0
    for item in feed_items:
        if not item["title"].lower().startswith("reply to:"):
            continue
        guid = item["guid"] or item["link"]
        if not guid or guid in seen_guids:
            continue
        body = format_reply_body(item)
        if dry_run:
            print(f"[dry-run] Would comment on #{issue_number} for reply {guid}")
        else:
            gh.create_comment(issue_number, body)
            print(f"Commented on #{issue_number} for reply {guid}")
        seen_guids.add(guid)
        posted += 1
    return posted


def sync(
    slugs: list[str],
    gh: GitHubClient,
    fetch: Callable[[str], str] = fetch_url,
    assignee: str = DEFAULT_ASSIGNEE,
    dry_run: bool = False,
) -> int:
    errors = 0
    issues = gh.list_issues()
    all_by_url, managed_open = index_issues(issues)

    # 1. Discover new unresolved topics for each plugin.
    for slug in slugs:
        feed_url = f"https://wordpress.org/support/plugin/{slug}/unresolved/feed/"
        try:
            items = parse_rss_items(fetch(feed_url))
        except Exception as exc:  # noqa: BLE001
            print(f"ERROR fetching {feed_url}: {exc}", file=sys.stderr)
            errors += 1
            continue

        for item in items:
            raw_url = item["link"] or item["guid"]
            if not raw_url:
                continue
            topic_url = normalize_topic_url(raw_url)
            if topic_url in all_by_url:
                continue

            title = strip_plugin_prefix(item["title"]) or topic_url
            body = format_issue_body(slug, item, topic_url)
            if dry_run:
                print(f"[dry-run] Would create issue '{title}' (assignee: {assignee}) for {topic_url}")
                continue

            try:
                created = gh.create_issue(title, body, assignee)
                print(f"Created issue #{created['number']}: {title}")
                all_by_url[topic_url] = created
                managed_open[topic_url] = created
            except Exception as exc:  # noqa: BLE001
                print(f"ERROR creating issue for {topic_url}: {exc}", file=sys.stderr)
                errors += 1

    # 2. For every open managed issue, sync new replies and close if resolved.
    for topic_url, issue in list(managed_open.items()):
        number = int(issue["number"])
        try:
            _sync_replies(gh, number, topic_url, fetch, dry_run)
        except Exception as exc:  # noqa: BLE001
            print(f"ERROR syncing replies for #{number} ({topic_url}): {exc}", file=sys.stderr)
            errors += 1

        try:
            resolved = is_topic_resolved(fetch(topic_url))
        except Exception as exc:  # noqa: BLE001
            print(f"ERROR checking status for #{number} ({topic_url}): {exc}", file=sys.stderr)
            errors += 1
            continue

        if resolved is True:
            if dry_run:
                print(f"[dry-run] Would close #{number} (resolved on WordPress.org)")
            else:
                gh.create_comment(number, f"This topic was marked as resolved on WordPress.org: {topic_url}")
                gh.close_issue(number)
                print(f"Closed issue #{number} (resolved on WordPress.org)")

    return 1 if errors else 0


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--dry-run", action="store_true", help="Log actions without creating/updating GitHub issues.")
    parser.add_argument("--config", type=Path, default=DEFAULT_PLUGINS_CONFIG, help="Path to wporg-plugins.json.")
    args = parser.parse_args()

    repo = os.environ.get("GITHUB_REPOSITORY", "").strip()
    token = os.environ.get("GITHUB_TOKEN", "").strip()
    assignee = os.environ.get("WPORG_ASSIGNEE", DEFAULT_ASSIGNEE).strip() or DEFAULT_ASSIGNEE

    if not repo or not token:
        print("ERROR: GITHUB_REPOSITORY and GITHUB_TOKEN environment variables are required.", file=sys.stderr)
        return 1

    slugs = load_plugin_slugs(args.config)
    return sync(slugs=slugs, gh=GitHubClient(repo, token), assignee=assignee, dry_run=args.dry_run)


if __name__ == "__main__":
    raise SystemExit(main())
