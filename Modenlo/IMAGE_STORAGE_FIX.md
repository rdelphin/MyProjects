# Image Storage Logic Fix - Temporary Until Order, Permanent After

## Problem
Customer-uploaded images were saved **permanently** (`uploads/originals/`) the moment
"Add to Cart" was clicked. Abandoned carts and failed checkouts left image files on
the server forever.

## New Lifecycle
1. **Add to Cart** - full-res image uploads to `uploads/temp/` (TEMPORARY) and a
   browser-side safety copy is stored in IndexedDB (`image-store.js`). The cart item
   keeps its small `previewImage` (localStorage) + `imageId` reference. UX unchanged.
2. **Checkout** - before submitting, each item's server copy is verified via
   `GET /api/image/:imageId`. If the temp copy expired, it is re-uploaded from the
   IndexedDB copy (reuses existing `uploadImageBlob`). If neither exists, a friendly
   error is shown and no order is created.
3. **Successful Order** - only after the order is written to `orders.json`, each image
   is moved `uploads/temp/ -> uploads/originals/` and the association
   (imageId <-> orderId <-> itemId/product/size) is recorded in
   `server/data/saved-images.json`.
4. **Cleanup** - a sweeper deletes temp images older than the TTL (runs at startup +
   every interval). Removing a cart item deletes its server temp copy immediately
   (`DELETE /api/temp-image/:imageId`) and its IndexedDB copy. Orphaned IndexedDB
   copies (item no longer in cart) are swept on page load.

## Files Changed
- `server/server.js` - temp storage dir, TTL sweeper, image status endpoint,
  temp-delete endpoint, order pre-validation (409 IMAGE_EXPIRED), post-order commit,
  saved-images index, admin download page supports imageId orders (legacy imageData
  orders still work), path-traversal guard on `/api/download-image/:imageId`.
  Removed dead in-memory `tempImageStore` (never populated by the disk path).
- `image-store.js` (NEW) - IndexedDB helper: save/load/delete item blobs + orphan sweep.
- `script.js` - addToCart stores browser copy; orphan sweep on load.
- `cart-script.js` - removeItem cleans browser + server temp copy; orphan sweep.
- `checkout-script.js` - `ensureImagesAvailable()` verify/re-upload step,
  409 IMAGE_EXPIRED auto-recovery + resubmit, browser-copy cleanup on success.
- `framer.html`, `cart.html`, `checkout.html` - load `image-store.js`.

## New/Changed Endpoints
- `POST /api/upload-image` - now writes to `uploads/temp/`; response adds
  `storage: 'temporary'` and `expiresAt`.
- `GET /api/image/:imageId` - status check: `temporary` | `saved` | 404 `missing`.
- `DELETE /api/temp-image/:imageId` - deletes a temp copy (never committed images).
- `POST /api/orders` - validates images exist before saving; commits them after;
  answers `409 {error: 'IMAGE_EXPIRED'}` if a referenced image vanished.

## Environment Variables (optional, set in Hostinger hPanel)
- `TEMP_IMAGE_TTL_HOURS` - temp retention (default `24`)
- `TEMP_CLEANUP_INTERVAL_MS` - sweeper interval (default `600000` = 10 min)

## Verified (local E2E, Dec 2026)
Add-to-cart leaves originals untouched; checkout commits + associates; expired temp
copy recovered from IndexedDB mid-checkout; total image loss shows friendly error and
creates no order; cart removal deletes temp + browser copies; abandoned cart temp
image auto-deleted after TTL; legacy imageData orders still downloadable; admin
download page works for both new (imageId) and legacy orders.