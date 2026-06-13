/* Global AJAX Request Engine & State Sync helper */

// 1. AJAX Cart Updates
function updateCartAjax(productId, quantity = 1, color = 'Default', size = 'OS', callback = null) {
    const params = new URLSearchParams();
    params.append('action', 'add');
    params.append('product_id', productId);
    params.append('quantity', quantity);
    params.append('color', color);
    params.append('size', size);

    fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            updateNavbarBadges(data.cart_count, null);
            showToast(data.message);
            if (callback) callback(data);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(err => {
        console.error('Cart update failed:', err);
        showToast('System connection issue. Check database.', 'error');
    });
}

// 2. AJAX Remove from Cart
function removeFromCartAjax(productId, color = 'Default', size = 'OS', callback = null) {
    const params = new URLSearchParams();
    params.append('action', 'remove');
    params.append('product_id', productId);
    params.append('color', color);
    params.append('size', size);

    fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            updateNavbarBadges(data.cart_count, null);
            showToast(data.message);
            if (callback) callback(data);
        } else {
            showToast(data.message, 'error');
        }
    });
}

// 3. AJAX Wishlist Toggle
function toggleWishlistAjax(productId, btnElement) {
    fetch(`api/wishlist.php?action=toggle&product_id=${productId}`, {
        method: 'POST'
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const icon = btnElement.querySelector('i');
            if (data.status === 'added') {
                icon.classList.add('fill-current', 'text-red-500');
                icon.classList.remove('text-gray-400');
            } else {
                icon.classList.remove('fill-current', 'text-red-500');
                icon.classList.add('text-gray-400');
            }
            updateNavbarBadges(null, data.wishlist_count);
            showToast(data.message);
        } else {
            showToast(data.message, 'error');
        }
    });
}

// 4. Update Header Badges manually
function updateNavbarBadges(cartCount = null, wishlistCount = null) {
    if (cartCount !== null) {
        const cartBadge = document.getElementById('header-cart-badge');
        if (cartBadge) {
            cartBadge.innerText = cartCount;
            if (parseInt(cartCount) > 0) {
                cartBadge.classList.remove('opacity-0');
                cartBadge.classList.add('opacity-100');
            } else {
                cartBadge.classList.add('opacity-0');
                cartBadge.classList.remove('opacity-100');
            }
        }
    }

    if (wishlistCount !== null) {
        const wishBadge = document.getElementById('header-wishlist-badge');
        if (wishBadge) {
            wishBadge.innerText = wishlistCount;
            if (parseInt(wishlistCount) > 0) {
                wishBadge.classList.remove('opacity-0');
                wishBadge.classList.add('opacity-100');
            } else {
                wishBadge.classList.add('opacity-0');
                wishBadge.classList.remove('opacity-100');
            }
        }
    }
}
