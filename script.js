document.addEventListener('DOMContentLoaded', () => {
    const products = [
        { id: 1, name: "Signature Espresso", price: 3.50, category: "Espresso", image: "assets/espresso.png", description: "Rich, bold, and concentrated shot of pure energy." },
        { id: 2, name: "Creamy Cappuccino", price: 4.50, category: "Cappuccino", image: "assets/cappuccino.png", description: "Perfectly balanced espresso with steamed milk and airy foam." },
        { id: 3, name: "Caffe Latte", price: 4.75, category: "Latte", image: "assets/latte.png", description: "Smooth espresso with a generous pour of steamed milk." },
        { id: 4, name: "Chocolate Mocha", price: 5.25, category: "Latte", image: "assets/mocha.png", description: "A decadent blend of espresso, dark chocolate, and milk." },
        { id: 5, name: "Iced Coffee Brew", price: 4.25, category: "Espresso", image: "assets/iced-coffee.png", description: "Refreshingly chilled brew over ice, perfect for warm days." },
        { id: 6, name: "Caramel Macchiato", price: 5.50, category: "Latte", image: "assets/macchiato.png", description: "Espresso marked with creamy milk and sweet caramel drizzle." },
        { id: 7, name: "Coffee Tiramisu", price: 6.50, category: "Desserts", image: "assets/espresso.png", description: "Classic Italian dessert with coffee-soaked ladyfingers." },
        { id: 8, name: "Chocolate Brownie", price: 4.00, category: "Desserts", image: "assets/cappuccino.png", description: "Rich, fudgy brownie with dark chocolate chunks." }
    ];
    let cart = JSON.parse(localStorage.getItem('coffeeCart')) || [];
    let isDarkMode = localStorage.getItem('theme') === 'dark';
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
    const renderProducts = (filteredList = products) => {
        if (!menuGrid) return; 
        menuGrid.innerHTML = filteredList.map(product => `
            <div class="menu-card" data-id="${product.id}">
                <img src="${product.image}" alt="${product.name}">
                <div class="card-content">
                    <div class="card-header">
                        <h3>${product.name}</h3>
                        <span class="card-price">$${product.price.toFixed(2)}</span>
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
    const handleFilter = (category) => {
        const filtered = category === 'All Items' || category === 'All' 
            ? products 
            : products.filter(p => p.category === category || (category === 'Classic Coffee' && p.category === 'Espresso') || (category === 'Milk-based' && p.category === 'Latte' || p.category === 'Cappuccino') || (category === 'Bakery' && p.category === 'Desserts'));
        renderProducts(filtered);
    };
    const handleSearch = (query) => {
        const filtered = products.filter(p => 
            p.name.toLowerCase().includes(query.toLowerCase())
        );
        renderProducts(filtered);
    };
    if (filterButtons) {
        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                filterButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                handleFilter(btn.textContent.trim());
            });
        });
    }
    if (searchInput) {
        searchInput.addEventListener('input', (e) => handleSearch(e.target.value));
    }
    const addToCart = (id) => {
        const product = products.find(p => p.id === id);
        const existingItem = cart.find(item => item.id === id);
        if (existingItem) {
            existingItem.quantity += 1;
        } else {
            cart.push({ ...product, quantity: 1 });
        }
        showNotification(`${product.name} added to cart!`);
        updateUI();
    };
    const updateQuantity = (id, change) => {
        const item = cart.find(item => item.id === id);
        if (item) {
            item.quantity += change;
            if (item.quantity <= 0) {
                removeFromCart(id);
            } else {
                updateUI();
            }
        }
    };
    const removeFromCart = (id) => {
        cart = cart.filter(item => item.id !== id);
        updateUI();
    };
    const clearCart = () => {
        cart = [];
        updateUI();
    };
    const calculateTotals = () => {
        const subtotal = cart.reduce((acc, item) => acc + (item.price * item.quantity), 0);
        const totalItems = cart.reduce((acc, item) => acc + item.quantity, 0);
        const deliveryFee = subtotal > 20 || subtotal === 0 ? 0 : 2.00;
        const discount = subtotal > 30 ? subtotal * 0.10 : 0;
        const finalTotal = subtotal - discount + deliveryFee;
        return { subtotal, totalItems, deliveryFee, discount, finalTotal };
    };
    const updateUI = () => {
        localStorage.setItem('coffeeCart', JSON.stringify(cart));
        const { totalItems, subtotal, discount, deliveryFee, finalTotal } = calculateTotals();
        if (cartCount) cartCount.textContent = totalItems;
        if (cartItemsContainer) {
            if (cart.length === 0) {
                cartItemsContainer.innerHTML = '<p class="empty-msg">Your cart is empty.</p>';
            } else {
                cartItemsContainer.innerHTML = cart.map(item => `
                    <div class="cart-item">
                        <img src="${item.image}" alt="${item.name}">
                        <div class="cart-item-info">
                            <h4>${item.name}</h4>
                            <p>$${item.price.toFixed(2)}</p>
                            <div class="qty-controls">
                                <button onclick="window.updateQty(${item.id}, -1)">-</button>
                                <span>${item.quantity}</span>
                                <button onclick="window.updateQty(${item.id}, 1)">+</button>
                            </div>
                        </div>
                        <i class="fas fa-trash remove-item" onclick="window.removeAt(${item.id})"></i>
                    </div>
                `).join('');
            }
        }
        const updateText = (id, value) => {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        };
        updateText('cart-subtotal', `$${subtotal.toFixed(2)}`);
        updateText('cart-discount', `-$${discount.toFixed(2)}`);
        updateText('cart-delivery', `+$${deliveryFee.toFixed(2)}`);
        updateText('cart-total', `$${finalTotal.toFixed(2)}`);
        window.updateQty = (id, change) => updateQuantity(id, change);
        window.removeAt = (id) => removeFromCart(id);
    };
    const validateForm = () => {
        if (!orderForm) return;
        const nameInput = document.getElementById('customer-name');
        const emailInput = document.getElementById('customer-email');
        const phoneInput = document.getElementById('customer-phone');
        const quantityInput = document.getElementById('order-quantity');
        const addressInput = document.getElementById('customer-address') || { value: "Verified" }; 
        const showError = (inputId, errorId, isValid) => {
            const errorEl = document.getElementById(errorId);
            if (errorEl) {
                errorEl.style.display = isValid ? 'none' : 'block';
            }
            const inputEl = document.getElementById(inputId);
            if (inputEl) {
                inputEl.style.borderColor = isValid ? '#ddd' : '#e74c3c';
            }
        };
        const isNameValid = (val) => val.trim().length >= 3;
        const isEmailValid = (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
        const isPhoneValid = (val) => /^\d{8,15}$/.test(val.replace(/\s/g, ''));
        const isQtyValid = (val) => parseInt(val) > 0;
        const isAddressValid = (val) => val.trim().length > 0;
        nameInput?.addEventListener('input', (e) => showError('customer-name', 'name-error', isNameValid(e.target.value)));
        emailInput?.addEventListener('input', (e) => showError('customer-email', 'email-error', isEmailValid(e.target.value)));
        phoneInput?.addEventListener('input', (e) => showError('customer-phone', 'phone-error', isPhoneValid(e.target.value)));
        quantityInput?.addEventListener('input', (e) => showError('order-quantity', 'quantity-error', isQtyValid(e.target.value)));
        orderForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const v1 = isNameValid(nameInput.value);
            const v2 = isEmailValid(emailInput.value);
            const v3 = isPhoneValid(phoneInput.value);
            const v4 = isQtyValid(quantityInput.value);
            const v5 = addressInput.value ? isAddressValid(addressInput.value) : true;
            if (v1 && v2 && v3 && v4 && v5) {
                if (popupOverlay) {
                    const msg = document.getElementById('popup-msg');
                    if (msg) msg.textContent = `Thank you, ${nameInput.value}! Your order has been placed successfully.`;
                    popupOverlay.style.display = 'flex';
                }
                clearCart();
                orderForm.reset();
            } else {
                showNotification("Please fix form errors before submitting.");
            }
        });
    };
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
    applyTheme();
    renderProducts();
    updateUI();
    validateForm();
    if (cartBtn) cartBtn.addEventListener('click', () => cartModal.classList.add('active'));
    if (closeCart) closeCart.addEventListener('click', () => cartModal.classList.remove('active'));
    if (closePopup) closePopup.addEventListener('click', () => popupOverlay.style.display = 'none');
});