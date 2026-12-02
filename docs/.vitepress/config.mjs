import { defineConfig } from 'vitepress';

export default defineConfig({
	base: process.env.VITEPRESS_BASE || '/wordpress-plugins/',
	cleanUrls: true,
	title: 'WordPress Plugins Docs',
	description:
		'User documentation for Sahajanand Post to Speech, Social Gallery Block, and WP Post Views.',
	themeConfig: {
		nav: [
			{ text: 'Home', link: '/' },
			{
				text: 'Plugins',
				items: [
					{
						text: 'Sahajanand Post to Speech',
						link: '/sahajanand-post-to-speech/',
					},
					{
						text: 'Social Gallery Block',
						link: '/social-gallery-block/',
					},
					{
						text: 'WP Post Views',
						link: '/wp-post-views/',
					},
				],
			},
			{
				text: 'WordPress.org Profile',
				link: 'https://profiles.wordpress.org/vanpariyar/#content-plugins',
			},
		],
		sidebar: {
			'/sahajanand-post-to-speech/': [
				{
					text: 'Sahajanand Post to Speech',
					items: [
						{ text: 'Overview', link: '/sahajanand-post-to-speech/' },
						{
							text: 'Getting Started',
							link: '/sahajanand-post-to-speech/guide/getting-started',
						},
						{
							text: 'Configuration',
							link: '/sahajanand-post-to-speech/guide/configuration',
						},
						{
							text: 'Browser vs API Mode',
							link: '/sahajanand-post-to-speech/guide/browser-vs-api',
						},
						{
							text: 'FAQ',
							link: '/sahajanand-post-to-speech/guide/faq',
						},
					],
				},
			],
			'/social-gallery-block/': [
				{
					text: 'Introduction',
					items: [
						{ text: 'Overview', link: '/social-gallery-block/' },
						{
							text: 'Getting Started',
							link: '/social-gallery-block/guide/getting-started',
						},
						{
							text: 'FAQ',
							link: '/social-gallery-block/guide/faq',
						},
					],
				},
				{
					text: 'Blocks',
					items: [
						{
							text: 'Instagram Gallery',
							link: '/social-gallery-block/guide/instagram',
						},
						{
							text: 'Twitter Gallery',
							link: '/social-gallery-block/guide/twitter',
						},
						{
							text: 'RSS Gallery',
							link: '/social-gallery-block/guide/rss',
						},
					],
				},
				{
					text: 'Usage & Integration',
					items: [
						{
							text: 'Shortcode Guide',
							link: '/social-gallery-block/guide/shortcode',
						},
					],
				},
			],
			'/wp-post-views/': [
				{
					text: 'Introduction',
					items: [
						{ text: 'Overview', link: '/wp-post-views/' },
						{
							text: 'Getting Started',
							link: '/wp-post-views/guide/getting-started',
						},
						{
							text: 'Configuration',
							link: '/wp-post-views/guide/configuration',
						},
					],
				},
				{
					text: 'Developers',
					items: [
						{
							text: 'Shortcodes',
							link: '/wp-post-views/guide/shortcodes',
						},
						{
							text: 'PHP Functions',
							link: '/wp-post-views/guide/functions',
						},
					],
				},
			],
		},
		socialLinks: [
			{
				icon: 'github',
				link: 'https://github.com/vanpariyar/wordpress-plugins',
			},
		],
		search: {
			provider: 'local',
		},
		footer: {
			message: 'Released under the GPLv2+ License.',
			copyright: 'Copyright © 2024-present Ronak Vanpariya',
		},
	},
});
