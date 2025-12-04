# Doctor Shorts Feed

A WordPress plugin that fetches YouTube Shorts from a specified channel using RapidAPI and updates a feed JSON field every 24 hours via wp-cron. Features a responsive 4/3/2/1-column layout by breakpoint, embedded YouTube player, Gutenberg block support, and optional Slick slider when there are more than 4 items.

## Features

-   ✅ Fetches YouTube Shorts from a specified channel using RapidAPI v2 API
-   ✅ Automatic daily updates via WordPress cron (wp-cron)
-   ✅ Manual update option in admin panel
-   ✅ Email notifications on API failures
-   ✅ Responsive frontend display with shortcode
-   ✅ Gutenberg block with ACF fields (Title & Background Color)
-   ✅ Filters videos to show only Shorts (via `/channel/shorts` endpoint)
-   ✅ 4/3/2/1-column responsive layout (desktop → tablet → mobile)
-   ✅ Optional Slick slider when there are more than 4 items
-   ✅ Admin settings page for configuration

## Installation

1. Upload the `doctor-shorts-feed` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Install and activate **Advanced Custom Fields (ACF)** plugin (required for Gutenberg block)
4. Go to **Settings > Doctor Shorts Feed** to configure

## Configuration

### Required Settings

1. **Channel ID**: Enter your YouTube Channel ID (e.g., `UC_aiEl2DpPTMFspj6m8EoLA`)
2. **RapidAPI Key**: Enter your RapidAPI key from your RapidAPI account

### Optional Settings

3. **Feed JSON**: This field is automatically updated by the cron job, but you can also paste JSON manually

## RapidAPI Setup

1. Create an account at [RapidAPI](https://rapidapi.com/)
2. Subscribe to **YouTube v2 API** (specifically `youtube-v2.p.rapidapi.com`)
3. Get your API key from the RapidAPI dashboard
4. Enter your API key in the plugin settings

### API Endpoint Used

-   **Shorts Endpoint**: `https://youtube-v2.p.rapidapi.com/channel/shorts`

The plugin calls the `/channel/shorts` endpoint, which returns Shorts for the configured channel ID. Any additional pagination/continuation is handled by RapidAPI; the plugin uses the first page of Shorts for performance and simplicity.

## Usage

### Shortcode

Use the following shortcode to display YouTube Shorts on any page or post:

```
[doctor_shorts_feed]
```

The shortcode will automatically:

-   Display embedded YouTube Shorts in a responsive grid on desktop/tablet
-   Use a 4/3/2/1-column layout by breakpoint:
    -   ≥1280px: 4 columns
    -   1024–1279px: 3 columns
    -   768–1023px: 2 columns
    -   0–767px: 1 column
-   When there are more than 4 items, initialize a Slick slider (carousel) with responsive `slidesToShow`

### Gutenberg Block

1. In the Gutenberg editor, search for **"Doctor Shorts Feed"** in the block inserter
2. Add the block to your page
3. Configure the block settings:
    - **Title**: Optional title for the feed section
    - **Background Color**: Select a background color for the section

The block will display the YouTube Shorts feed with your custom title and background color.

### Cron Job

The plugin automatically schedules a wp-cron job that runs every 24 hours to update the feed. The cron job will:

-   Fetch videos from multiple pages (up to 5 pages) using continuation tokens
-   Filter videos to show only Shorts (60 seconds or less)
-   Update the Feed JSON field
-   Save the last continuation token for reference
-   Send an email notification if the API call fails or returns no items

**Note**: wp-cron relies on site traffic to trigger. For more reliable execution on low-traffic sites, consider setting up a server-side cron job to trigger `wp-cron.php`.

### Manual Update

You can manually trigger a feed update from the plugin settings page by clicking the **"Update Feed Now"** button.

## Layout & Responsive Design

### Desktop & Responsive Layout

-   **≥1280px**: 4-column grid layout, larger spacing, larger fonts
-   **1024–1279px**: 3-column grid layout
-   **768–1023px**: 2-column grid layout
-   **0–767px**: 1-column layout with optional Slick slider when there are more than 4 items

## Error Handling

The plugin will send email notifications to the site administrator if:

-   Channel ID or RapidAPI Key is missing
-   API request fails
-   API returns an error code
-   API response is null or invalid JSON
-   API response contains no videos or videos count is less than 1

## Data Storage

The feed JSON is stored in the WordPress database:

-   **Location**: WordPress `wp_options` table
-   **Option Name**: `dsf_feed_json`
-   **View/Edit**: Available in Settings > Doctor Shorts Feed

The JSON structure includes at least:

```json
{
  "videos": [...],
  "total_fetched": 150,
  "total_shorts": 45,
  "debug_info": {
    "all_videos_count": 150,
    "shorts_after_filter": 45
  }
}
```

## File Structure

```
doctor-shorts-feed/
├── doctor-shorts-feed.php          # Main plugin file
├── includes/
│   ├── class-dsf-activator.php    # Activation/deactivation hooks
│   ├── class-dsf-api.php           # API handler and cron job
│   ├── class-dsf-admin.php         # Admin settings page
│   ├── class-dsf-frontend.php      # Frontend rendering (shortcode)
│   └── class-dsf-blocks.php        # Gutenberg block registration
├── gutenberg-blocks/
│   └── doctor-shorts-feed/
│       ├── blocks.json             # Block configuration
│       ├── fields.php              # ACF field definitions
│       ├── template.php            # Block template
│       └── stylesheet.css          # Block-specific styles
├── assets/
│   └── css/
│       └── style.css               # Frontend styles
└── README.md                        # This file
```

## Requirements

-   WordPress 5.0 or higher
-   PHP 7.2 or higher
-   Advanced Custom Fields (ACF) plugin (for Gutenberg block support)
-   Active RapidAPI account with YouTube v2 API subscription

## API Details

### How It Works

1. **Request**: Calls the `/channel/shorts` endpoint for the configured channel ID
2. **Filtering**: Ensures returned videos match the configured channel ID
3. **Storage**: Saves the resulting Shorts list to the WordPress database
4. **Display**: Renders videos using the shortcode or Gutenberg block with embedded YouTube iframes

## Troubleshooting

### Feed Not Updating

1. Check that Channel ID and RapidAPI Key are correctly entered
2. Verify your RapidAPI subscription is active
3. Check cron status in Settings > Doctor Shorts Feed
4. Try manual update using "Update Feed Now" button
5. Check email notifications for error messages

### No Videos Displaying

1. Verify Feed JSON field contains data
2. Check that videos exist in the JSON structure
3. Ensure the JSON format matches expected structure
4. Try manually updating the feed

### Block Not Appearing

1. Ensure Advanced Custom Fields (ACF) plugin is installed and activated
2. Check that ACF Pro is not required (this plugin uses free ACF)
3. Clear WordPress cache if using caching plugins

## Support

For issues or questions:

1. Check the plugin settings page for cron status
2. Review error email notifications
3. Verify RapidAPI subscription status
4. Check WordPress debug log for PHP errors

## Changelog

### Version 1.0.0

-   Initial release
-   RapidAPI v2 integration
-   Automatic pagination with continuation tokens
-   Gutenberg block support
-   Responsive two-column desktop layout
-   Mobile-optimized single-column layout
-   Shortcode support
-   Email error notifications
-   Admin settings page

## License

GPL v2 or later

## Credits

Developed for fetching and displaying YouTube Shorts from a doctor's channel using RapidAPI.
