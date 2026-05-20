document.addEventListener('DOMContentLoaded', () => {
    // State
    let products = [];
    let cartItems = [];
    let cartTotal = 0;
    let isDarkMode = localStorage.getItem('theme') === 'dark';

    // DOM Elements
    const body = document.body;
    const themeToggle = document.getElementById('theme-toggle');
    const cartBtn = document.getElementById('cart-btn');
    const cartModal = document.getElementById('cart-modal');
    const closeCart = document.getElementById('close-cart');
    const cartItemsContainer = document.getElementById('cart-items-container');
    const cartCount = document.querySelector('.cart-count');
    const menuGrid = document.getElementById('menu-grid');
    const orderForm = document.getElementById('order-form');
    const popupOverlay = document.getElementById('popup-overlay');
    const closePopup = document.getElementById('close-popup');
    const searchInput = document.querySelector('.search-container input');
    const filterButtons = document.querySelectorAll('.filter-btn');

    // -----------------------------------------
    // 1. PRODUCTS INTEGRATION
    // -----------------------------------------
    const fetchProducts = async () => {
        try {
            const response = await fetch('products/get.php');
            const data = await response.json();
            if (data.success) {
                products = data.data;
                renderProducts(products);
            } else {
                showNotification("Failed to load products");
            }
        } catch (error) {
            console.error('Error fetching products:', error);
            showNotification("Server error while loading products.");
        }
    };

    const renderProducts = (filteredList) => {
        if (!menuGrid) return;
        menuGrid.innerHTML = filteredList.map(product => `
            <div class="menu-card" data-id="${product.id}">
                <img src="${product.image.startsWith('http') || product.image.startsWith('assets') ? product.image : 'assets/' + product.image}" alt="${product.name}" onerror="this.src='assets/espresso.png'">
                <div class="card-content">
                    <div class="card-header">
                        <h3>${product.name}</h3>
                        <span class="card-price">$${parseFloat(product.price).toFixed(2)}</span>
                    </div>
                    <p>${product.description}</p>
                    <button class="add-to-cart" data-id="${product.id}">Add to Cart</button>
                </div>
            </div>
        `).join('');
        
        document.querySelectorAll('.add-to-cart').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = parseInt(e.target.dataset.id);
                addToCart(id);
            });
        });
    };

    const fetchCategories = async () => {
        try {
            const response = await fetch('categories/get.php');
            const data = await response.json();
            if (data.success) {
                const filterContainer = document.querySelector('.filter-container');
                if (filterContainer) {
                    filterContainer.innerHTML = `<button class="filter-btn active">All Items</button>` + 
                        data.data.map(c => `<button class="filter-btn">${c.name}</button>`).join('');
                    
                    const filterButtons = document.querySelectorAll('.filter-btn');
                    filterButtons.forEach(btn => {
                        btn.addEventListener('click', () => {
                            filterButtons.forEach(b => b.classList.remove('active'));
                            btn.classList.add('active');
                            handleFilter(btn.textContent.trim());
                        });
                    });
                }
            }
        } catch (error) {
            console.error('Error fetching categories:', error);
        }
    };

    const handleFilter = (category) => {
        const filtered = category === 'All Items' || category === 'All' 
            ? products 
            : products.filter(p => p.category_name === category || p.category_name?.includes(category));
        renderProducts(filtered);
    };

    const handleSearch = (query) => {
        const filtered = products.filter(p => 
            p.name.toLowerCase().includes(query.toLowerCase())
        );
        renderProducts(filtered);
    };

    if (searchInput) {
        searchInput.addEventListener('input', (e) => handleSearch(e.target.value));
    }

    // -----------------------------------------
    // 2. CART INTEGRATION
    // -----------------------------------------
    const fetchCart = async () => {
        try {
            const response = await fetch('cart/get.php');
            // If unauthorized, just clear cart locally
            if (response.status === 401) {
                cartItems = [];
                cartTotal = 0;
                updateCartUI();
                return;
            }
            const data = await response.json();
            if (data.success) {
                cartItems = data.data.items || [];
                cartTotal = data.data.total || 0;
                updateCartUI();
            }
        } catch (error) {
            console.error('Error fetching cart:', error);
        }
    };

    const addToCart = async (productId) => {
        try {
            const response = await fetch('cart/add.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, quantity: 1 })
            });
            const data = await response.json();
            if (response.status === 401) {
                showNotification("Please log in to add items to cart.");
                setTimeout(() => window.location.href = 'login.html', 1500);
                return;
            }
            if (data.success) {
                const product = products.find(p => p.id === productId);
                showNotification(`${product ? product.name : 'Item'} added to cart!`);
                fetchCart(); // Refresh cart from server
            } else {
                showNotification(data.message || "Failed to add to cart");
            }
        } catch (error) {
            console.error('Error adding to cart:', error);
        }
    };

    const updateQuantity = async (productId, currentQty, change) => {
        const newQty = currentQty + change;
        if (newQty <= 0) {
            removeFromCart(productId);
            return;
        }
        
        try {
            const response = await fetch('cart/update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, quantity: newQty })
            });
            const data = await response.json();
            if (data.success) {
                fetchCart(); // Refresh cart from server
            }
        } catch (error) {
            console.error('Error updating cart:', error);
        }
    };

    const removeFromCart = async (productId) => {
        try {
            const response = await fetch('cart/delete.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId })
            });
            const data = await response.json();
            if (data.success) {
                fetchCart(); // Refresh cart from server
            }
        } catch (error) {
            console.error('Error removing from cart:', error);
        }
    };

    const updateCartUI = () => {
        const totalItemsCount = cartItems.reduce((acc, item) => acc + item.quantity, 0);
        if (cartCount) cartCount.textContent = totalItemsCount;
        
        if (cartItemsContainer) {
            if (cartItems.length === 0) {
                cartItemsContainer.innerHTML = '<p class="empty-msg">Your cart is empty.</p>';
            } else {
                cartItemsContainer.innerHTML = cartItems.map(item => `
                    <div class="cart-item">
                        <img src="${item.image.startsWith('http') || item.image.startsWith('assets') ? item.image : 'assets/' + item.image}" alt="${item.name}" onerror="this.src='assets/espresso.png'">
                        <div class="cart-item-info">
                            <h4>${item.name}</h4>
                            <p>$${parseFloat(item.price).toFixed(2)}</p>
                            <div class="qty-controls">
                                <button onclick="window.updateQty(${item.product_id}, ${item.quantity}, -1)">-</button>
                                <span>${item.quantity}</span>
                                <button onclick="window.updateQty(${item.product_id}, ${item.quantity}, 1)">+</button>
                            </div>
                        </div>
                        <i class="fas fa-trash remove-item" onclick="window.removeAt(${item.product_id})"></i>
                    </div>
                `).join('');
            }
        }

        const deliveryFee = cartTotal > 20 || cartTotal === 0 ? 0 : 2.00;
        const discount = cartTotal > 30 ? cartTotal * 0.10 : 0;
        const finalTotal = cartTotal - discount + deliveryFee;

        const updateText = (id, value) => {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        };

        updateText('cart-subtotal', `$${cartTotal.toFixed(2)}`);
        updateText('cart-discount', `-$${discount.toFixed(2)}`);
        updateText('cart-delivery', `+$${deliveryFee.toFixed(2)}`);
        updateText('cart-total', `$${finalTotal.toFixed(2)}`);

        // Expose to window for inline onclick handlers
        window.updateQty = updateQuantity;
        window.removeAt = removeFromCart;
    };

    // -----------------------------------------
    // 3. CHECKOUT / ORDERS INTEGRATION
    // -----------------------------------------
    const validateForm = () => {
        if (!orderForm) return;

        orderForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            if (cartItems.length === 0) {
                showNotification("Your cart is empty!");
                return;
            }

            try {
                const response = await fetch('orders/create.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({}) // Backend computes everything from session
                });
                const data = await response.json();

                if (response.status === 401) {
                    showNotification("Please log in to complete checkout.");
                    setTimeout(() => window.location.href = 'login.html', 1500);
                    return;
                }

                if (data.success) {
                    if (popupOverlay) {
                        const msg = document.getElementById('popup-msg');
                        if (msg) msg.textContent = `Thank you! Your order #${data.order_id} has been placed successfully.`;
                        popupOverlay.style.display = 'flex';
                    }
                    orderForm.reset();
                    fetchCart(); // Will empty the UI cart since backend cleared it
                } else {
                    showNotification(data.message || "Failed to process order.");
                }
            } catch (error) {
                console.error("Checkout error:", error);
                showNotification("Server error during checkout.");
            }
        });
    };

    // -----------------------------------------
    // 4. THEME & NOTIFICATIONS
    // -----------------------------------------
    const applyTheme = () => {
        body.setAttribute('data-theme', isDarkMode ? 'dark' : 'light');
        if (themeToggle) {
            themeToggle.innerHTML = isDarkMode ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        }
        localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
    };

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            isDarkMode = !isDarkMode;
            applyTheme();
        });
    }

    const showNotification = (message) => {
        let toast = document.querySelector('.toast-notification');
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'toast-notification';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    };

    // Initialize
    applyTheme();
    if (menuGrid) fetchProducts();
    if (document.querySelector('.filter-container')) fetchCategories();
    if (cartBtn || cartItemsContainer) fetchCart();
    validateForm();

    if (cartBtn) cartBtn.addEventListener('click', () => cartModal.classList.add('active'));
    if (closeCart) closeCart.addEventListener('click', () => cartModal.classList.remove('active'));
    if (closePopup) closePopup.addEventListener('click', () => popupOverlay.style.display = 'none');
});
