# Clean PHP RSS Social Feed

A secure, production-ready PHP RSS feed system for serving social media content with optional cleaning and sanitization.

## Features

- ✅ **Secure by default**: Environment-based configuration, rate limiting, input validation
- ✅ **Multiple feed variants**: General RSS, 1stContact.ai optimized, and cleaned variants
- ✅ **Content cleaning**: Removes external links, normalizes whitespace
- ✅ **Duplicate prevention**: GUID-based deduplication
- ✅ **Rate limiting**: Prevents abuse of add-item endpoint
- ✅ **Security logging**: Optional debug logging for security events
- ✅ **XML safe**: Proper escaping and CDATA handling

## Setup

### 1. Clone or download this repository

```bash
git clone https://github.com/SterlingGhostGraves/clean-php-rss-social-feed.git
cd clean-php-rss-social-feed
```

### 2. Configure environment

```bash
cp .env.example .env
```

Edit `.env` and set your configuration:

```env
FEED_SECRET=your-secure-random-key-here-minimum-32-characters
SITE_URL=https://example.com/feed.php
CHANNEL_TITLE=Your Feed Title
CHANNEL_DESCRIPTION=Your Feed Description
RATE_LIMIT_REQUESTS_PER_MINUTE=10
MAX_ITEMS=100
DEBUG_MODE=0
```

**Important**: Generate a strong secret:

```bash
# On Linux/Mac
openssl rand -hex 32

# On Windows or online
# Use https://www.random.org/strings/ or similar
```

### 3. Set file permissions

```bash
# Make directory writable for items.json
chmod 755 .

# If using debug logging
mkdir logs
chmod 755 logs
```

### 4. Deploy to web server

Copy all files to your web server's document root.

## Feed Endpoints

### Public Feeds (GET)

- **`feed.php`** - Complete feed with all metadata
- **`feed-clean.php`** - Cleaned feed (Reddit URLs removed)
- **`feed-1stcontact.php`** - Optimized for 1stContact.ai

### Add Items (POST)

**Endpoint**: `add-item.php`

**Required Headers**:
```
X-FEED-SECRET: your-configured-secret
Content-Type: application/json
```

**Request Body**:
```json
{
  "title": "Post title",
  "caption": "Post content",
  "guid": "unique-identifier",
  "image_url": "https://example.com/image.jpg",
  "alt_text": "Image description",
  "source_url": "https://source.com",
  "pexels_credit": "Photo credit",
  "pexels_page_url": "https://pexels.com/photo/...",
  "pubDate": "Thu, 28 May 2026 00:32:55 +0000"
}
```

**Example using cURL**:
```bash
curl -X POST https://example.com/add-item.php \
  -H "X-FEED-SECRET: your-configured-secret" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Real Estate Tip",
    "caption": "Always verify property easements before buying",
    "guid": "unique-id-123",
    "image_url": "https://images.pexels.com/photo-123.jpg"
  }'
```

**Response**:
```json
{
  "success": true,
  "message": "Item added to RSS feed",
  "guid": "unique-id-123",
  "total_items": 42,
  "bytes_written": 1234
}
```

## Security Features

### 1. Secret-based Authentication
- Required header: `X-FEED-SECRET`
- Validated using constant-time comparison (prevents timing attacks)
- Minimum 32 characters recommended

### 2. Rate Limiting
- File-based token bucket implementation
- Configurable requests per minute
- Client IP tracked and stored in temp directory

### 3. Input Validation
- All required fields validated
- String sanitization
- XML escaping for all output

### 4. Security Headers
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`

### 5. Logging
- Optional security event logging (enable in `.env`)
- Logs: authentication failures, rate limit violations, configuration errors
- Written to `security.log`

## File Structure

```
.
├── .env.example              # Environment configuration template
├── .gitignore                # Git ignore rules (hides .env, items.json)
├── config.php                # Configuration loader
├── security.php              # Security utilities and functions
├── feed.php                  # General RSS feed
├── feed-clean.php            # Cleaned RSS feed
├── feed-1stcontact.php       # 1stContact.ai optimized feed
├── add-item.php              # Item submission endpoint
├── items.json                # Feed items (auto-created)
└── README.md                 # This file
```

## Usage Examples

### Add item via n8n webhook

In n8n, use a Webhook node with:

- **URL**: `https://your-domain.com/add-item.php`
- **Method**: POST
- **Headers**: `X-FEED-SECRET: your-secret`
- **Body**: JSON with required fields

### Subscribe to feed

In any RSS reader (Feedly, Apple Podcasts, etc.):

- Copy your feed URL: `https://your-domain.com/feed.php`
- Or the 1stContact variant: `https://your-domain.com/feed-1stcontact.php`
- Paste into RSS reader

## Troubleshooting

### "Forbidden" error when adding items

- ✅ Verify `X-FEED-SECRET` header matches `.env` `FEED_SECRET`
- ✅ Check header is exactly `X-FEED-SECRET` (case-sensitive)
- ✅ Ensure `.env` file exists and is readable

### "Too Many Requests" error

- ✅ Client IP is being rate limited
- ✅ Adjust `RATE_LIMIT_REQUESTS_PER_MINUTE` in `.env`
- ✅ Wait for rate limit window to pass (1 minute)

### Feed returns empty

- ✅ Check `items.json` has been created
- ✅ Verify items were added via `add-item.php`
- ✅ Check file permissions (directory should be writable)

### Debugging

Enable debug mode in `.env`:

```env
DEBUG_MODE=1
```

Security events will be logged to `security.log`.

## Deployment Checklist

- [ ] Copy `.env.example` to `.env`
- [ ] Generate strong `FEED_SECRET` (minimum 32 characters)
- [ ] Update `SITE_URL` to your domain
- [ ] Update `CHANNEL_TITLE` and `CHANNEL_DESCRIPTION`
- [ ] Set `DEBUG_MODE=0` in production
- [ ] Ensure directory is writable by web server
- [ ] Test feed endpoints in browser
- [ ] Test add-item endpoint with valid secret
- [ ] Verify rate limiting works (send >10 requests in 1 minute)
- [ ] Monitor `security.log` for suspicious activity

## License

MIT License - See LICENSE file for details

## Support

For issues or questions, please open an issue on GitHub.
