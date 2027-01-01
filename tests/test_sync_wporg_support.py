"""Unit tests for scripts/sync-wporg-support.py."""

from __future__ import annotations

import importlib.util
import unittest
from pathlib import Path

SCRIPT_PATH = Path(__file__).resolve().parent.parent / "scripts" / "sync-wporg-support.py"
SPEC = importlib.util.spec_from_file_location("sync_wporg_support", SCRIPT_PATH)
assert SPEC and SPEC.loader
MOD = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(MOD)

PLUGIN_FEED_XML = """<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <channel>
    <item>
      <guid>https://wordpress.org/support/topic/token-now-required-by-insta/</guid>
      <title>[Social Gallery Block – Instagram, Twitter &#038; RSS Feed Gallery] Token now required by Insta?</title>
      <link>https://wordpress.org/support/topic/token-now-required-by-insta/</link>
      <pubDate>Sat, 18 Jul 2026 08:32:39 +0000</pubDate>
      <dc:creator>Kevin Kemp</dc:creator>
      <description><![CDATA[
        <p>
          Replies: 1
        </p>
        <p class="wp-block-paragraph">I downloaded nd tried it. It returns 429 errors so I guess insta requires a token of some kind now?</p>
      ]]></description>
    </item>
  </channel>
</rss>
"""

TOPIC_FEED_XML = """<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <channel>
    <item>
      <guid>https://wordpress.org/support/topic/token-now-required-by-insta/#post-18968627</guid>
      <title>Token now required by Insta?</title>
      <link>https://wordpress.org/support/topic/token-now-required-by-insta/#post-18968627</link>
      <pubDate>Sat, 18 Jul 2026 08:32:39 +0000</pubDate>
      <dc:creator>Kevin Kemp</dc:creator>
      <description><![CDATA[<p>Initial question</p>]]></description>
    </item>
    <item>
      <guid>https://wordpress.org/support/topic/token-now-required-by-insta/#post-19108104</guid>
      <title>Reply To: [Social Gallery Block] Token now required by Insta?</title>
      <link>https://wordpress.org/support/topic/token-now-required-by-insta/#post-19108104</link>
      <pubDate>Tue, 29 Dec 2026 18:02:16 +0000</pubDate>
      <dc:creator>Ronak J Vanpariya</dc:creator>
      <description><![CDATA[<p>Hi <a href="https://wordpress.org/support/users/cleartel/">@cleartel</a><br />Fixed on live site.</p>]]></description>
    </item>
  </channel>
</rss>
"""

TOPIC_FEED_WITH_SECOND_REPLY = TOPIC_FEED_XML.replace(
    "</channel>",
    """
    <item>
      <guid>https://wordpress.org/support/topic/token-now-required-by-insta/#post-19999999</guid>
      <title>Reply To: [Social Gallery Block] Token now required by Insta?</title>
      <link>https://wordpress.org/support/topic/token-now-required-by-insta/#post-19999999</link>
      <pubDate>Wed, 30 Dec 2026 07:00:00 +0000</pubDate>
      <dc:creator>Kevin Kemp</dc:creator>
      <description><![CDATA[<p>Thanks, works now!</p>]]></description>
    </item>
  </channel>""",
)

EMPTY_FEED_XML = """<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel></channel></rss>"""


class FakeGitHub:
    def __init__(self, issues: list[dict] | None = None) -> None:
        self.issues: list[dict] = list(issues or [])
        self.comments: dict[int, list[dict]] = {}
        self.closed: list[int] = []
        self._next_number = 100

    def list_issues(self) -> list[dict]:
        return list(self.issues)

    def list_comments(self, number: int) -> list[dict]:
        return list(self.comments.get(number, []))

    def create_issue(self, title: str, body: str, assignee: str) -> dict:
        issue = {
            "number": self._next_number,
            "title": title,
            "body": body,
            "state": "open",
            "assignees": [assignee],
        }
        self._next_number += 1
        self.issues.append(issue)
        return issue

    def create_comment(self, number: int, body: str) -> dict:
        comment = {"body": body}
        self.comments.setdefault(number, []).append(comment)
        return comment

    def close_issue(self, number: int) -> dict:
        for issue in self.issues:
            if issue["number"] == number:
                issue["state"] = "closed"
        self.closed.append(number)
        return {"number": number, "state": "closed"}


class SyncWporgSupportTests(unittest.TestCase):
    def test_helpers(self) -> None:
        self.assertEqual(
            MOD.normalize_topic_url("https://wordpress.org/support/topic/foo#post-123"),
            "https://wordpress.org/support/topic/foo/",
        )
        self.assertEqual(
            MOD.strip_plugin_prefix("[My Plugin &#038; More] Broken layout"),
            "Broken layout",
        )
        items = MOD.parse_rss_items(PLUGIN_FEED_XML)
        self.assertEqual(len(items), 1)
        self.assertIn("429 errors", MOD.html_to_text(items[0]["description"]))
        self.assertNotIn("Replies:", MOD.html_to_text(items[0]["description"]))
        self.assertTrue(MOD.is_topic_resolved('<li class="topic-resolved">Status: resolved</li>'))
        self.assertFalse(MOD.is_topic_resolved('<li class="topic-resolved">Status: not resolved</li>'))
        self.assertIsNone(MOD.is_topic_resolved("<html><body>unknown</body></html>"))

    def test_full_lifecycle_without_duplicates(self) -> None:
        manual_issue = {
            "number": 10,
            "title": "duplicate a post",
            "body": "https://wordpress.org/support/topic/duplicate-a-post/\r\nDetails",
            "state": "open",
        }
        pr_item = {
            "number": 11,
            "title": "Some PR",
            "body": "https://wordpress.org/support/topic/token-now-required-by-insta/",
            "state": "open",
            "pull_request": {},
        }
        gh = FakeGitHub([manual_issue, pr_item])
        state = {
            "topic_feed": TOPIC_FEED_XML,
            "topic_html": '<li class="topic-resolved">Status: not resolved</li>',
        }
        responses = {
            "https://wordpress.org/support/plugin/social-gallery-block/unresolved/feed/": lambda: PLUGIN_FEED_XML,
            "https://wordpress.org/support/plugin/wp-post-views/unresolved/feed/": lambda: """
                <rss version="2.0" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel><item>
                  <guid>https://wordpress.org/support/topic/duplicate-a-post/</guid>
                  <title>[WP Post Views] duplicate a post</title>
                  <link>https://wordpress.org/support/topic/duplicate-a-post/</link>
                  <dc:creator>someone</dc:creator>
                  <description>body</description>
                </item></channel></rss>
            """,
            "https://wordpress.org/support/plugin/sahajanand-post-to-speech/unresolved/feed/": lambda: EMPTY_FEED_XML,
            "https://wordpress.org/support/topic/token-now-required-by-insta/feed/": lambda: state["topic_feed"],
            "https://wordpress.org/support/topic/token-now-required-by-insta/": lambda: state["topic_html"],
        }
        fetch = lambda url: responses[url]()
        slugs = ["social-gallery-block", "wp-post-views", "sahajanand-post-to-speech"]

        # Run 1: creates issue #100 (assigned to vanpariyar), skips manual #10 & PR #11, posts 1 reply.
        rc = MOD.sync(slugs, gh, fetch=fetch, assignee="vanpariyar")
        self.assertEqual(rc, 0)
        created = [i for i in gh.issues if i["number"] == 100]
        self.assertEqual(len(created), 1)
        self.assertEqual(created[0]["title"], "Token now required by Insta?")
        self.assertEqual(created[0]["assignees"], ["vanpariyar"])
        self.assertEqual(len(gh.comments[100]), 1)
        self.assertIn("[@cleartel](https://wordpress.org/support/users/cleartel/)", gh.comments[100][0]["body"])
        self.assertEqual(gh.closed, [])

        # Run 2: idempotent — no duplicate issue, no duplicate comment.
        rc = MOD.sync(slugs, gh, fetch=fetch, assignee="vanpariyar")
        self.assertEqual(rc, 0)
        self.assertEqual(len(gh.issues), 3)
        self.assertEqual(len(gh.comments[100]), 1)

        # Run 3: unknown status never closes; new reply IS added.
        state["topic_feed"] = TOPIC_FEED_WITH_SECOND_REPLY
        state["topic_html"] = "<html>no status marker</html>"
        rc = MOD.sync(slugs, gh, fetch=fetch, assignee="vanpariyar")
        self.assertEqual(rc, 0)
        self.assertEqual(len(gh.comments[100]), 2)
        self.assertIn("Thanks, works now!", gh.comments[100][1]["body"])
        self.assertEqual(gh.closed, [])

        # Run 4: marked resolved on WordPress.org -> closing comment + issue closed.
        state["topic_html"] = '<li class="topic-resolved">Status: resolved</li>'
        rc = MOD.sync(slugs, gh, fetch=fetch, assignee="vanpariyar")
        self.assertEqual(rc, 0)
        self.assertEqual(gh.closed, [100])
        self.assertEqual(len(gh.comments[100]), 3)
        self.assertIn("marked as resolved", gh.comments[100][2]["body"])


if __name__ == "__main__":
    unittest.main()
