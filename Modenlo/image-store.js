// image-store.js - Browser-side safety copy of customer images (IndexedDB)
//
// WHY THIS EXISTS:
// Server-side customer images are stored TEMPORARILY (uploads/temp) from the
// moment "Add to Cart" is clicked, and are only moved to permanent storage after
// an order is placed successfully. Temp copies expire (TTL) so abandoned carts
// never leave images behind.
//
// This module keeps a full-resolution copy of each cart item's image in the
// browser (IndexedDB) while the item sits in the cart. If the server temp copy
// expires before checkout, checkout re-uploads from this local copy - so the
// customer never loses their image mid-checkout.
//
// All methods fail soft: if IndexedDB is unavailable or errors, the cart keeps
// working using the server temp copy only.

(function () {
    const DB_NAME = 'modenlo-images';
    const DB_VERSION = 1;
    const STORE_NAME = 'items';

    function openDB() {
        return new Promise((resolve, reject) => {
            if (!window.indexedDB) {
                reject(new Error('IndexedDB not available'));
                return;
            }
            const request = indexedDB.open(DB_NAME, DB_VERSION);
            request.onupgradeneeded = () => {
                const db = request.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    db.createObjectStore(STORE_NAME, { keyPath: 'itemId' });
                }
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }

    // Save the full-resolution image blob for a cart item (keyed by item id)
    async function saveItemBlob(itemId, blob) {
        try {
            const db = await openDB();
            await new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_NAME, 'readwrite');
                tx.objectStore(STORE_NAME).put({
                    itemId: String(itemId),
                    blob: blob,
                    size: blob.size,
                    savedAt: new Date().toISOString()
                });
                tx.oncomplete = resolve;
                tx.onerror = () => reject(tx.error);
            });
            db.close();
            console.log(`[IMAGE STORE] Saved browser copy for item ${itemId} (${(blob.size / 1024 / 1024).toFixed(2)}MB)`);
            return true;
        } catch (error) {
            // Non-fatal: the server temp copy still covers the cart lifetime
            console.warn('[IMAGE STORE] Could not save browser copy:', error.message);
            return false;
        }
    }

    // Load the full-resolution image blob for a cart item (or null)
    async function loadItemBlob(itemId) {
        try {
            const db = await openDB();
            const record = await new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_NAME, 'readonly');
                const request = tx.objectStore(STORE_NAME).get(String(itemId));
                request.onsuccess = () => resolve(request.result);
                request.onerror = () => reject(request.error);
            });
            db.close();
            return record ? record.blob : null;
        } catch (error) {
            console.warn('[IMAGE STORE] Could not load browser copy:', error.message);
            return null;
        }
    }

    // Delete the browser copy for a cart item (order placed / item removed)
    async function deleteItemBlob(itemId) {
        try {
            const db = await openDB();
            await new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_NAME, 'readwrite');
                tx.objectStore(STORE_NAME).delete(String(itemId));
                tx.oncomplete = resolve;
                tx.onerror = () => reject(tx.error);
            });
            db.close();
            console.log(`[IMAGE STORE] Deleted browser copy for item ${itemId}`);
            return true;
        } catch (error) {
            console.warn('[IMAGE STORE] Could not delete browser copy:', error.message);
            return false;
        }
    }

    // Remove browser copies belonging to items that are no longer in the cart
    // (e.g. item removed in another tab, or stale data from an old session)
    async function sweepOrphans(cart) {
        try {
            const db = await openDB();
            const cartIds = new Set((cart || []).map(item => String(item.id)));
            const allRecords = await new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_NAME, 'readonly');
                const request = tx.objectStore(STORE_NAME).getAll();
                request.onsuccess = () => resolve(request.result);
                request.onerror = () => reject(request.error);
            });
            
            let removed = 0;
            for (const record of allRecords) {
                if (!cartIds.has(String(record.itemId))) {
                    await new Promise((resolve, reject) => {
                        const tx = db.transaction(STORE_NAME, 'readwrite');
                        tx.objectStore(STORE_NAME).delete(record.itemId);
                        tx.oncomplete = resolve;
                        tx.onerror = () => reject(tx.error);
                    });
                    removed++;
                }
            }
            db.close();
            
            if (removed > 0) {
                console.log(`[IMAGE STORE] Cleaned up ${removed} orphaned browser image copy(ies)`);
            }
            return removed;
        } catch (error) {
            console.warn('[IMAGE STORE] Sweep failed:', error.message);
            return 0;
        }
    }

    window.ImageStore = { saveItemBlob, loadItemBlob, deleteItemBlob, sweepOrphans };
})();