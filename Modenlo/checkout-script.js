// API Configuration - works on localhost, mobile devices, production, AND file:// protocol
const API_BASE = window.location.protocol === 'file:' 
    ? 'http://localhost:3000/api'  // Use localhost when opened as file://
    : `${window.location.origin}/api`;  // Use current origin when via web server

console.log('[CONFIG] Protocol:', window.location.protocol);
console.log('[CONFIG] API_BASE:', API_BASE);

// Connection check function
async function checkAPIHealth() {
    try {
        console.log('[HEALTH CHECK] Testing API connectivity...');
        const response = await fetch(`${API_BASE}/health`, {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json'
            }
        });
        
        if (!response.ok) {
            console.warn('[HEALTH CHECK] API returned non-OK status:', response.status);
            return false;
        }
        
        const data = await response.json();
        console.log('[HEALTH CHECK] API is accessible:', data);
        return data.success === true;
    } catch (error) {
        console.error('[HEALTH CHECK] Failed to reach API:', error);
        return false;
    }
}

// Retry fetch with exponential backoff
async function retryFetch(url, options, maxRetries = 3) {
    let lastError;
    
    for (let attempt = 1; attempt <= maxRetries; attempt++) {
        try {
            console.log(`[FETCH] Attempt ${attempt}/${maxRetries} to ${url}`);
            
            const response = await fetch(url, options);
            console.log(`[FETCH] Attempt ${attempt} response:`, response.status, response.statusText);
            
            return response; // Return response (caller will check if ok)
            
        } catch (error) {
            lastError = error;
            console.error(`[FETCH] Attempt ${attempt} failed:`, error.message);
            
            // Don't retry on last attempt
            if (attempt < maxRetries) {
                // Exponential backoff: 1s, 2s, 4s
                const delay = Math.pow(2, attempt - 1) * 1000;
                console.log(`[FETCH] Retrying in ${delay}ms...`);
                await new Promise(resolve => setTimeout(resolve, delay));
            }
        }
    }
    
    // All retries failed
    throw lastError;
}

// Regenerate full-resolution final image from original image + transform parameters
function regenerateFullResolutionImage(originalImageData, transformParams, frameSize, orientation) {
    return new Promise((resolve, reject) => {
        // Load the original high-res image
        const img = new Image();
        img.onload = function() {
            console.log(`[REGEN] Loaded original image: ${img.width}x${img.height}px`);
            
            // Get print dimensions at 300 DPI
            const frameSizeParts = frameSize.split('x');
            let printWidth, printHeight;
            
            if (orientation === 'portrait') {
                printWidth = parseInt(frameSizeParts[0]) * 300;
                printHeight = parseInt(frameSizeParts[1]) * 300;
            } else {
                printWidth = parseInt(frameSizeParts[1]) * 300;
                printHeight = parseInt(frameSizeParts[0]) * 300;
            }
            
            // Create output canvas at full print resolution
            const outputCanvas = document.createElement('canvas');
            const outputCtx = outputCanvas.getContext('2d');
            outputCanvas.width = printWidth;
            outputCanvas.height = printHeight;
            
            // Fill with white background
            outputCtx.fillStyle = 'white';
            outputCtx.fillRect(0, 0, printWidth, printHeight);
            
            // Calculate the crop and positioning (using same logic as script.js generateFinalImage)
            const displaySize = 600; // The preview canvas size used during composition
            const printAspect = printWidth / printHeight;
            
            // Calculate crop area in display coordinates
            let cropWidth, cropHeight;
            if (printAspect > 1) {
                cropWidth = displaySize;
                cropHeight = displaySize / printAspect;
            } else {
                cropHeight = displaySize;
                cropWidth = displaySize * printAspect;
            }
            
            // Calculate image dimensions with zoom
            const zoom = transformParams.zoom / 100;
            const imgAspect = img.width / img.height;
            const cropAspect = cropWidth / cropHeight;
            
            let drawWidth, drawHeight;
            if (imgAspect > cropAspect) {
                drawWidth = cropWidth * zoom;
                drawHeight = drawWidth / imgAspect;
            } else {
                drawHeight = cropHeight * zoom;
                drawWidth = drawHeight * imgAspect;
            }
            
            // Center the image and apply position offset (in display coordinates)
            const displayX = (displaySize - drawWidth) / 2 + transformParams.position.x;
            const displayY = (displaySize - drawHeight) / 2 + transformParams.position.y;
            
            // Calculate crop area position
            let cropX, cropY;
            if (printAspect > 1) {
                cropX = 0;
                cropY = (displaySize - cropHeight) / 2;
            } else {
                cropX = (displaySize - cropWidth) / 2;
                cropY = 0;
            }
            
            // Calculate which part of the original image to draw
            const sourceX = (cropX - displayX) * (img.width / drawWidth);
            const sourceY = (cropY - displayY) * (img.height / drawHeight);
            const sourceWidth = cropWidth * (img.width / drawWidth);
            const sourceHeight = cropHeight * (img.height / drawHeight);
            
            // Draw the cropped portion at FULL RESOLUTION
            outputCtx.drawImage(
                img,
                sourceX, sourceY, sourceWidth, sourceHeight,
                0, 0, printWidth, printHeight
            );
            
            // Convert to data URL (PNG for lossless quality)
            const fullResDataUrl = outputCanvas.toDataURL('image/png');
            console.log(`[REGEN] Generated full-res image: ${printWidth}x${printHeight}px (${(fullResDataUrl.length / 1024 / 1024).toFixed(2)}MB)`);
            resolve(fullResDataUrl);
        };
        
        img.onerror = function() {
            reject(new Error('Failed to load original image'));
        };
        
        img.src = originalImageData;
    });
}

// Upload single image using multipart/form-data (NEW - Better for mobile!)
async function uploadImageBlob(imageDataUrl, itemId) {
    return new Promise((resolve, reject) => {
        // Convert data URL to blob
        fetch(imageDataUrl)
            .then(res => res.blob())
            .then(async (blob) => {
                // Create FormData with blob
                const formData = new FormData();
                formData.append('image', blob, `${itemId}.jpg`);
                formData.append('itemId', itemId);
                
                console.log(`[IMAGE UPLOAD] Uploading image for item ${itemId}, size: ${(blob.size / 1024 / 1024).toFixed(2)}MB`);
                
                try {
                    // Upload with retry logic
                    const response = await retryFetch(`${API_BASE}/upload-image`, {
                        method: 'POST',
                        body: formData // No Content-Type header - browser sets it with boundary
                    }, 3);
                    
                    if (!response.ok) {
                        const errorText = await response.text();
                        throw new Error(`Upload failed: ${response.status} - ${errorText}`);
                    }
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        console.log(`[IMAGE UPLOAD] Successfully uploaded ${itemId}: ${result.imageId} (${result.sizeMB}MB)`);
                        resolve(result.imageId);
                    } else {
                        reject(new Error(result.error || 'Upload failed'));
                    }
                } catch (error) {
                    console.error(`[IMAGE UPLOAD] Error uploading ${itemId}:`, error);
                    reject(error);
                }
            })
            .catch(error => {
                console.error(`[IMAGE UPLOAD] Error converting to blob:`, error);
                reject(error);
            });
    });
}

// Upload all images and return items with imageIds
async function uploadAllImages(items, submitButton, originalButtonText) {
    const uploadedItems = [];
    
    for (let i = 0; i < items.length; i++) {
        const item = items[i];
        
        // Update button with progress
        submitButton.textContent = `Uploading images (${i + 1}/${items.length})...`;
        
        try {
            if (item.imageData) {
                // Upload image and get imageId
                const imageId = await uploadImageBlob(item.imageData, item.id);
                
                // Replace imageData with imageId (much smaller payload!)
                uploadedItems.push({
                    ...item,
                    imageId: imageId,
                    imageData: undefined, // Remove large base64 string
                    previewImage: item.previewImage // Keep preview for emails
                });
            } else {
                // No image data (shouldn't happen, but handle gracefully)
                uploadedItems.push(item);
            }
        } catch (error) {
            console.error(`[IMAGE UPLOAD] Failed to upload image ${i + 1}:`, error);
            throw new Error(`Failed to upload image ${i + 1}: ${error.message}`);
        }
    }
    
    console.log(`[IMAGE UPLOAD] Successfully uploaded ${items.length} images`);
    return uploadedItems;
}

// DOM Elements
const checkoutForm = document.getElementById('checkoutForm');
const orderItemsEl = document.getElementById('orderItems');
const subtotalEl = document.getElementById('subtotal');
const shippingEl = document.getElementById('shipping');
const taxEl = document.getElementById('tax');
const totalEl = document.getElementById('total');

// Get checkout data from localStorage
function getCheckoutData() {
    const data = localStorage.getItem('modenloCheckout');
    return data ? JSON.parse(data) : null;
}

// Display order items
function displayOrderItems(items) {
    orderItemsEl.innerHTML = items.map(item => `
        <div class="order-item">
            <div class="order-item-name">
                ${item.frameSizeName}" ${item.orientation}<br>
                <small style="color: #999;">${item.mountName}</small>
            </div>
            <div class="order-item-price">
                $${item.totalPrice.toFixed(2)}
            </div>
        </div>
    `).join('');
}

// Display order summary
function displayOrderSummary(checkoutData) {
    if (!checkoutData) {
        alert('No checkout data found. Redirecting to cart...');
        window.location.href = 'cart.html';
        return;
    }

    const { items, totals } = checkoutData;
    
    displayOrderItems(items);
    
    subtotalEl.textContent = `$${totals.subtotal.toFixed(2)}`;
    shippingEl.textContent = `$${totals.shipping.toFixed(2)}`;
    taxEl.textContent = `$${totals.tax.toFixed(2)}`;
    totalEl.textContent = `$${totals.total.toFixed(2)}`;
}

// Get full cart data (with imageData)
function getFullCart() {
    const cart = localStorage.getItem('modenloCart');
    return cart ? JSON.parse(cart) : [];
}

// Ensure every cart item has a live image on the server.
// Images are stored TEMPORARILY at add-to-cart and only become permanent after
// a successful order. If a server temp copy expired (cart idle past the TTL),
// re-upload it from the browser-side IndexedDB copy so no image is lost during
// checkout. Updates the localStorage cart so retries use the fresh imageId.
async function ensureImagesAvailable(fullCart, submitButton) {
    let anyReuploaded = false;
    
    for (let i = 0; i < fullCart.length; i++) {
        const item = fullCart[i];
        if (!item.imageId) continue; // legacy item with embedded imageData
        
        submitButton.textContent = `Verifying image ${i + 1} of ${fullCart.length}...`;
        
        // Check the server temp copy is still there
        let status = 'missing';
        try {
            const response = await fetch(`${API_BASE}/image/${item.imageId}`);
            if (response.ok) {
                const data = await response.json();
                status = data.status || 'missing';
            }
        } catch (error) {
            console.warn('[CHECKOUT] Could not verify image', item.imageId, '-', error.message);
            // Can't reach the status endpoint: assume the add-to-cart copy is
            // still there. The server re-validates before saving the order.
            status = 'temporary';
        }
        
        if (status === 'temporary' || status === 'saved') {
            console.log(`[CHECKOUT] Item ${item.id}: image ${item.imageId} available (${status})`);
            continue;
        }
        
        // Temp copy is gone - recover from the browser-side copy
        console.log(`[CHECKOUT] Item ${item.id}: temp image expired, recovering from browser copy...`);
        const blob = window.ImageStore ? await window.ImageStore.loadItemBlob(item.id) : null;
        
        if (!blob) {
            // Neither the server nor the browser has the image anymore
            throw new Error(`IMAGE_LOST:${item.id}`);
        }
        
        // Reuse the existing upload helper (converts blob to data URL first)
        const dataUrl = await new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = () => reject(new Error('Failed to read image from browser storage'));
            reader.readAsDataURL(blob);
        });
        
        const newImageId = await uploadImageBlob(dataUrl, item.id);
        console.log(`[CHECKOUT] Item ${item.id}: re-uploaded as ${newImageId}`);
        
        // Keep the cart in localStorage in sync so a retry uses the fresh imageId
        item.imageId = newImageId;
        anyReuploaded = true;
    }
    
    if (anyReuploaded) {
        localStorage.setItem('modenloCart', JSON.stringify(fullCart));
    }
}

// Handle form submission - NEW TWO-STAGE UPLOAD
async function handleCheckout(e) {
    e.preventDefault();
    
    const checkoutData = getCheckoutData();
    if (!checkoutData) {
        alert('Error: No checkout data found');
        return;
    }
    
    // Disable submit button to prevent double submission
    const submitButton = e.target.querySelector('button[type="submit"]');
    const originalButtonText = submitButton.textContent;
    submitButton.disabled = true;
    submitButton.textContent = 'Checking connection...';
    
    // First, check if API is reachable
    console.log('[CHECKOUT] Testing API connectivity before submitting order...');
    const apiHealthy = await checkAPIHealth();
    
    if (!apiHealthy) {
        console.error('[CHECKOUT] API health check failed');
        alert('Unable to connect to the order service. Please check your internet connection and try again.\n\nIf the problem persists, please contact support.');
        submitButton.disabled = false;
        submitButton.textContent = originalButtonText;
        return;
    }
    
    console.log('[CHECKOUT] API is healthy, verifying image availability...');
    
    // Get full cart items (temporary server copies from add-to-cart,
    // plus browser-side safety copies in IndexedDB)
    const fullCart = getFullCart();
    
    // Verify each image is still available on the server; re-upload from the
    // browser copy if a temp copy expired. Prevents image loss during checkout.
    try {
        await ensureImagesAvailable(fullCart, submitButton);
    } catch (error) {
        console.error('[CHECKOUT] Image verification failed:', error);
        submitButton.disabled = false;
        submitButton.textContent = originalButtonText;
        
        if (error.message.startsWith('IMAGE_LOST:')) {
            alert('We could not recover the image for one of your items - it is no longer available in your browser or on our server.\n\nPlease add that item to your cart again from the product page, then complete checkout.');
        } else {
            alert(`Failed to verify your images: ${error.message}\n\nPlease check your connection and try again.`);
        }
        return;
    }
    
    console.log('[CHECKOUT] All images verified, preparing order...');
    submitButton.textContent = 'Processing order...';
    
    // Merge checkout items with cart items (imageIds already exist)
    const fullOrderItems = checkoutData.items.map(checkoutItem => {
        const cartItem = fullCart.find(item => item.id === checkoutItem.id);
        
        if (!cartItem) {
            console.error(`[CHECKOUT] Cart item ${checkoutItem.id} not found`);
            return checkoutItem;
        }
        
        // Images verified on the server during add-to-cart / recovery step above
        return {
            ...checkoutItem,
            imageId: cartItem.imageId,  // Reference to temporary file on server (full-res!)
            previewImage: cartItem.previewImage
        };
    });
    
    try {
        // All images verified/available on the server - submit the order
        console.log('[CHECKOUT] Images available, proceeding to order submission...');
        
        // Submit order with imageIds (images already on server!)
        console.log('[CHECKOUT] Submitting order...');
        
        // Collect form data
        const orderData = {
            contact: {
                email: document.getElementById('email').value
            },
            shipping: {
                firstName: document.getElementById('firstName').value,
                lastName: document.getElementById('lastName').value,
                address: document.getElementById('address').value,
                city: document.getElementById('city').value,
                state: document.getElementById('state').value,
                zipCode: document.getElementById('zipCode').value,
                phone: document.getElementById('phone').value
            },
            payment: {
                method: document.querySelector('input[name="paymentMethod"]:checked').value
            },
            order: {
                items: fullOrderItems,  // Items with imageIds (pointing to server files!)
                totals: checkoutData.totals,
                orderDate: new Date().toISOString()
            }
        };
        
        // Log the order payload size (should be much smaller now!)
        const payloadSize = JSON.stringify(orderData).length;
        console.log('[CHECKOUT] Order payload size:', payloadSize, 'bytes (~' + (payloadSize / 1024).toFixed(2) + 'KB)');
        
        // Submit order to backend with retry logic
        let response = await retryFetch(`${API_BASE}/orders`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(orderData)
        }, 3); // Try up to 3 times
        
        // Rare race: a temp copy expired between verification and submission
        // (server answers 409 IMAGE_EXPIRED). Recover from the browser copy
        // once and resubmit so the customer doesn't lose their order.
        if (response.status === 409) {
            let errorData = null;
            try { errorData = await response.clone().json(); } catch (e) { /* not JSON */ }
            
            if (errorData && errorData.error === 'IMAGE_EXPIRED') {
                console.log('[CHECKOUT] Server reported expired image(s) - recovering from browser copy and resubmitting...');
                await ensureImagesAvailable(fullCart, submitButton);
                
                // Refresh imageIds in the order payload from the (updated) cart
                for (const orderItem of fullOrderItems) {
                    const cartItem = fullCart.find(c => c.id === orderItem.id);
                    if (cartItem && cartItem.imageId) orderItem.imageId = cartItem.imageId;
                }
                
                response = await retryFetch(`${API_BASE}/orders`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(orderData)
                }, 3);
            }
        }
        
        // Log response details for debugging
        console.log('[CHECKOUT] Response status:', response.status);
        console.log('[CHECKOUT] Response statusText:', response.statusText);
        
        // Check if response is ok before parsing
        if (!response.ok) {
            // Try to get error message from response
            let errorMessage = `Server error: ${response.status} ${response.statusText}`;
            
            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                try {
                    const errorData = await response.json();
                    errorMessage = errorData.error || errorMessage;
                } catch (e) {
                    console.error('Failed to parse error response as JSON:', e);
                }
            } else {
                const errorText = await response.text();
                console.error('Non-JSON response received:', errorText.substring(0, 500));
                
                if (errorText.includes('<!DOCTYPE') || errorText.includes('<html')) {
                    errorMessage = 'Server returned an error page. Please check if the server is running correctly.';
                }
            }
            
            throw new Error(errorMessage);
        }
        
        // Now safe to parse JSON
        const result = await response.json();
        
        if (result.success) {
            console.log('[CHECKOUT] Order completed successfully:', result.orderId);
            
            // Store order for success page
            const orderWithId = {
                ...orderData,
                orderId: result.orderId,
                customerEmailSent: result.customerEmailSent,
                adminEmailSent: result.adminEmailSent
            };
            localStorage.setItem('modenloLastOrder', JSON.stringify(orderWithId));
            
            // Order placed - the server has committed the images permanently.
            // Remove the browser-side safety copies (no longer needed).
            if (window.ImageStore) {
                fullOrderItems.forEach(item => {
                    if (item.id) window.ImageStore.deleteItemBlob(item.id);
                });
            }
            
            // Clear cart and checkout data
            localStorage.removeItem('modenloCart');
            localStorage.removeItem('modenloCheckout');
            
            // Redirect to success page
            window.location.href = 'order-success.html';
        } else {
            throw new Error(result.error || 'Failed to process order');
        }
    } catch (error) {
        console.error('[CHECKOUT] Error during checkout:', error);
        console.error('[CHECKOUT] Error type:', error.name);
        console.error('[CHECKOUT] Error stack:', error.stack);
        
        // Provide helpful error message
        let userMessage = 'Error processing your order. Please try again.';
        
        if (error.message.startsWith('IMAGE_LOST:')) {
            userMessage = 'We could not recover the image for one of your items - it is no longer available in your browser or on our server.\n\nPlease add that item to your cart again from the product page, then complete checkout.';
        } else if (error.message.includes('Failed to upload image')) {
            userMessage = `${error.message}\n\nPlease check your internet connection and try again.`;
        } else if (error.message.includes('Failed to fetch') || error.name === 'TypeError') {
            userMessage = 'Unable to connect to the order service.\n\n' +
                         'This may be due to:\n' +
                         '• Poor internet connection\n' +
                         '• Server maintenance\n\n' +
                         'Please check your connection and try again.';
        } else if (error.message.includes('Server returned an error page')) {
            userMessage = 'The order service is temporarily unavailable.\n\n' +
                         'Please try again in a few moments.';
        }
        
        alert(userMessage);
        
        // Re-enable submit button
        submitButton.disabled = false;
        submitButton.textContent = originalButtonText;
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    const checkoutData = getCheckoutData();
    displayOrderSummary(checkoutData);
    
    // Attach event listener
    checkoutForm.addEventListener('submit', handleCheckout);
});
