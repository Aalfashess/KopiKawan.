// Initialize Feather Icons
feather.replace();

// ===== VARIABEL UTAMA =====
const cartModal = document.getElementById('cart-modal');
const cartButton = document.getElementById('shopping-cart');
const closeCart = document.querySelector('.close-cart');
const navbarNav = document.querySelector('.navbar-nav');
const hamburger = document.getElementById('hamburger-menu');
const profileDropdown = document.getElementById('profile-dropdown');
const profileToggle = document.getElementById('profile-toggle');

// ===== SEARCH ELEMENTS =====
const searchToggle = document.getElementById('search-toggle');
const searchBox = document.getElementById('search-box');
const searchInput = document.getElementById('search-input');
const searchButton = document.getElementById('search-btn');
const searchSuggestions = document.createElement('div');
searchSuggestions.className = 'search-suggestions';
searchBox.appendChild(searchSuggestions);

// Menu data untuk suggestions
let menuData = [];

// ===== FUNGSI UTAMA =====

// Initialize menu data dari DOM
function initializeMenuData() {
    const menuCards = document.querySelectorAll('.coffee-card');
    menuData = Array.from(menuCards).map(card => ({
        name: card.dataset.name || '',
        element: card
    }));
}

// Fungsi untuk menutup semua elemen
function closeAllElements() {
    if (navbarNav) navbarNav.classList.remove('active');
    if (profileDropdown) profileDropdown.classList.remove('active');
    if (cartModal) cartModal.classList.remove('active');
    if (searchBox) searchBox.classList.remove('active');
    searchSuggestions.classList.remove('active');
}

// ===== NAVBAR FUNCTIONALITY =====

// Hamburger Menu Toggle
if (hamburger && navbarNav) {
    hamburger.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        navbarNav.classList.toggle('active');
        
        if (navbarNav.classList.contains('active')) {
            closeAllElements();
            navbarNav.classList.add('active');
        }
    });
}

// Profile Dropdown Toggle
if (profileToggle && profileDropdown) {
    profileToggle.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        profileDropdown.classList.toggle('active');
        
        if (profileDropdown.classList.contains('active')) {
            closeAllElements();
            profileDropdown.classList.add('active');
        }
    });
}

// Cart Modal Toggle
if (cartButton && cartModal) {
    cartButton.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        closeAllElements();
        cartModal.classList.add('active');
        updateCartDisplay();
    });
}

// Close Cart Modal
if (closeCart && cartModal) {
    closeCart.addEventListener('click', (e) => {
        e.preventDefault();
        cartModal.classList.remove('active');
    });
}

// ===== SUGAR BUTTON FUNCTIONALITY =====
document.addEventListener('click', function(e) {
    // Handle sugar buttons
    if (e.target.classList.contains('sugar-btn')) {
        e.preventDefault();
        const sugarButtons = e.target.parentElement.querySelectorAll('.sugar-btn');
        sugarButtons.forEach(btn => btn.classList.remove('active'));
        e.target.classList.add('active');
    }
});

// ===== SEARCH FUNCTIONALITY =====

// Enhanced search toggle dengan animasi
if (searchToggle && searchBox) {
    searchToggle.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        
        closeAllElements();
        searchBox.classList.toggle('active');
        
        if (searchBox.classList.contains('active')) {
            searchInput.focus();
            initializeMenuData();
        } else {
            clearSearch();
        }
    });
}

// Enhanced search input handling
if (searchInput) {
    let searchTimeout;
    
    searchInput.addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            const query = e.target.value.trim();
            
            if (query.length > 0) {
                if (query.length >= 2) {
                    showSearchSuggestions(query);
                }
                filterMenu(query);
            } else {
                clearSearch();
            }
        }, 300);
    });
    
    // Keyboard navigation untuk suggestions
    searchInput.addEventListener('keydown', (e) => {
        const suggestions = searchSuggestions.querySelectorAll('.suggestion-item');
        const activeSuggestion = searchSuggestions.querySelector('.suggestion-item.active');
        
        if (e.key === 'ArrowDown' && suggestions.length > 0) {
            e.preventDefault();
            const next = activeSuggestion ? 
                activeSuggestion.nextElementSibling : suggestions[0];
            setActiveSuggestion(next);
        } else if (e.key === 'ArrowUp' && suggestions.length > 0) {
            e.preventDefault();
            const prev = activeSuggestion ? 
                activeSuggestion.previousElementSibling : suggestions[suggestions.length - 1];
            setActiveSuggestion(prev);
        } else if (e.key === 'Enter' && activeSuggestion) {
            e.preventDefault();
            activeSuggestion.click();
        } else if (e.key === 'Escape') {
            clearSearch();
            searchInput.blur();
        }
    });
    
    searchInput.addEventListener('blur', () => {
        setTimeout(() => {
            searchSuggestions.classList.remove('active');
        }, 200);
    });
}

// Enhanced search button
if (searchButton) {
    searchButton.addEventListener('click', (e) => {
        e.preventDefault();
        performSearch();
    });
}

// Fungsi untuk menampilkan suggestions
function showSearchSuggestions(query) {
    const lowerQuery = query.toLowerCase();
    const matches = menuData.filter(item => 
        item.name.toLowerCase().includes(lowerQuery)
    ).slice(0, 5);
    
    if (matches.length > 0) {
        searchSuggestions.innerHTML = matches.map(item => `
            <div class="suggestion-item" data-name="${item.name}">
                <i data-feather="coffee"></i>
                ${highlightText(item.name, query)}
            </div>
        `).join('');
        
        searchSuggestions.classList.add('active');
        feather.replace();
        
        searchSuggestions.querySelectorAll('.suggestion-item').forEach(item => {
            item.addEventListener('click', () => {
                searchInput.value = item.dataset.name;
                performSearch();
                searchSuggestions.classList.remove('active');
            });
            
            item.addEventListener('mouseenter', () => {
                setActiveSuggestion(item);
            });
        });
    } else {
        searchSuggestions.classList.remove('active');
    }
}

// Fungsi untuk set active suggestion
function setActiveSuggestion(suggestion) {
    searchSuggestions.querySelectorAll('.suggestion-item').forEach(item => {
        item.classList.remove('active');
    });
    if (suggestion) {
        suggestion.classList.add('active');
    }
}

// Enhanced search function
function performSearch() {
    const query = searchInput.value.trim();
    
    if (query) {
        searchButton.innerHTML = '<div class="search-loading active"></div>';
        
        setTimeout(() => {
            filterMenu(query);
            searchBox.classList.remove('active');
            searchButton.innerHTML = '<i data-feather="search"></i>';
            feather.replace();
            
            const menuSection = document.getElementById('menu');
            if (menuSection) {
                menuSection.scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }, 500);
    }
}

// Enhanced filter menu dengan highlight dan ukuran normal
function filterMenu(query) {
    const menuCards = document.querySelectorAll('.coffee-card');
    const lowerCaseQuery = query.toLowerCase().trim();
    let found = false;

    const menuContainer = document.querySelector('.menu-container'); 
    let noResult = document.getElementById('no-search-result');
    
    // Hapus highlight sebelumnya dan kembalikan ukuran normal
    menuCards.forEach(card => {
        const itemName = card.querySelector('h3');
        if (itemName) {
            itemName.innerHTML = itemName.textContent;
        }
        // Kembalikan ke display normal (block) dan ukuran normal
        card.style.display = 'block';
        card.style.transform = 'none';
        card.style.opacity = '1';
    });
    
    menuCards.forEach(card => {
        const itemName = card.dataset.name ? card.dataset.name.toLowerCase() : '';
        const itemNameElement = card.querySelector('h3');
        
        if (itemName.includes(lowerCaseQuery)) {
            card.style.display = 'block';
            
            // Highlight teks yang cocok
            if (itemNameElement) {
                itemNameElement.innerHTML = highlightText(itemNameElement.textContent, query);
            }
            
            // Animasi highlight dengan ukuran normal
            card.style.animation = 'none';
            setTimeout(() => {
                card.style.animation = 'pulseHighlight 1s ease';
            }, 10);
            
            found = true;
        } else {
            card.style.display = 'none';
        }
    });

    if (noResult) {
        noResult.remove();
    }
    
    if (!found && query) {
        noResult = document.createElement('div');
        noResult.id = 'no-search-result';
        noResult.innerHTML = `
            <div style="text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">☕</div>
                <h3 style="color: var(--primary); margin-bottom: 0.5rem;">Menu Tidak Ditemukan</h3>
                <p style="color: var(--text-light); font-size: 1rem;">
                    Tidak ada hasil untuk "<strong>${query}</strong>"<br>
                    Coba kata kunci lain atau lihat menu lengkap kami.
                </p>
            </div>
        `;
        
        if (menuContainer) {
            menuContainer.appendChild(noResult);
        }
    } else if (!query) {
        clearSearch();
    }
}

// Fungsi untuk highlight teks
function highlightText(text, query) {
    if (!query) return text;
    
    const regex = new RegExp(`(${query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    return text.replace(regex, '<span class="highlight">$1</span>');
}

// Fungsi clear search
function clearSearch() {
    const menuCards = document.querySelectorAll('.coffee-card');
    const noResult = document.getElementById('no-search-result');
    
    menuCards.forEach(card => {
        card.style.display = 'block';
        const itemName = card.querySelector('h3');
        if (itemName) {
            itemName.innerHTML = itemName.textContent;
        }
    });
    
    if (noResult) {
        noResult.remove();
    }
    
    searchSuggestions.classList.remove('active');
    searchInput.value = '';
}

// ===== CART FUNCTIONALITY =====
function addMenuToCart(name, price, image, button) {
    // Animasi button
    const originalText = button.innerHTML;
    button.innerHTML = '✓ Ditambahkan';
    button.style.background = 'linear-gradient(45deg, #4CAF50, #45a049)';
    button.disabled = true;
    
    setTimeout(() => {
        button.innerHTML = originalText;
        button.style.background = 'linear-gradient(45deg, var(--light-brown), var(--dark-brown))';
        button.disabled = false;
    }, 1500);
    
    // Kirim request ke server
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=add&name=${encodeURIComponent(name)}&price=${price}&image=${encodeURIComponent(image)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.total_items);
            showNotification('Item berhasil ditambahkan ke keranjang!', 'success');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Gagal menambahkan item!', 'error');
    });
}

function updateCartDisplay() {
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_cart'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayCartItems(data.items);
        }
    });
}

function displayCartItems(items) {
    const cartItems = document.getElementById('cart-items');
    const cartTotal = document.getElementById('cart-total');
    
    if (Object.keys(items).length === 0) {
        cartItems.innerHTML = '<div style="text-align: center; padding: 2rem; color: var(--text-light);">Keranjang belanja kosong</div>';
        cartTotal.textContent = 'IDR 0';
        return;
    }
    
    let total = 0;
    let itemsHTML = '';
    
    for (const [name, item] of Object.entries(items)) {
        const itemTotal = item.qty * item.price;
        total += itemTotal;
        
        itemsHTML += `
            <div class="cart-item">
                <img src="${item.image}" alt="${name}">
                <div class="cart-item-details">
                    <h3>${name}</h3>
                    <p>IDR ${item.price.toLocaleString()}</p>
                </div>
                <div class="quantity-control">
                    <button onclick="updateQuantity('${name.replace(/'/g, "\\'")}', ${item.qty - 1})">-</button>
                    <span>${item.qty}</span>
                    <button onclick="updateQuantity('${name.replace(/'/g, "\\'")}', ${item.qty + 1})">+</button>
                </div>
                <button class="remove-btn" onclick="removeItem('${name.replace(/'/g, "\\'")}')">
                    <i data-feather="trash-2"></i>
                </button>
            </div>
        `;
    }
    
    cartItems.innerHTML = itemsHTML;
    cartTotal.textContent = `IDR ${total.toLocaleString()}`;
    feather.replace();
}

function updateQuantity(name, newQty) {
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update_qty&name=${encodeURIComponent(name)}&qty=${newQty}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartDisplay();
            updateCartBadge(data.total_items);
        }
    });
}

function removeItem(name) {
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=remove&name=${encodeURIComponent(name)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartDisplay();
            updateCartBadge(data.total_items);
            showNotification('Item dihapus dari keranjang!', 'success');
        }
    });
}

function updateCartBadge(totalItems) {
    const cartBadge = document.getElementById('cart-badge');
    const cartButton = document.getElementById('shopping-cart');
    
    if (totalItems > 0) {
        if (!cartBadge) {
            const badge = document.createElement('span');
            badge.id = 'cart-badge';
            badge.className = 'badge-cart';
            badge.style.cssText = 'position: absolute; top: -8px; right: -8px; background: #ff4444; color: white; border-radius: 50%; padding: 3px 7px; font-size: 0.7rem; font-weight: bold; min-width: 18px; height: 18px; text-align: center; line-height: 1; border: 2px solid #2c2c2c; z-index: 1000;';
            badge.textContent = totalItems;
            cartButton.appendChild(badge);
        } else {
            cartBadge.textContent = totalItems;
        }
    } else if (cartBadge) {
        cartBadge.remove();
    }
}

// ===== NOTIFICATION FUNCTION =====
function showNotification(message, type = 'success') {
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

// ===== ACTIVE NAVIGATION =====
function setActiveNavLink() {
    const sections = document.querySelectorAll('section');
    const navLinks = document.querySelectorAll('.navbar-nav a');
    
    window.addEventListener('scroll', () => {
        let current = '';
        const scrollPos = window.scrollY + 100;
        
        sections.forEach(section => {
            const sectionTop = section.offsetTop;
            const sectionHeight = section.clientHeight;
            if (scrollPos >= sectionTop && scrollPos < sectionTop + sectionHeight) {
                current = section.getAttribute('id');
            }
        });
        
        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href').substring(1) === current) {
                link.classList.add('active');
            }
        });
    });
}

// ===== CLOSE MODALS WHEN CLICKING OUTSIDE =====
document.addEventListener('click', (e) => {
    // Close search
    if (searchBox && searchToggle && !searchBox.contains(e.target) && !searchToggle.contains(e.target)) {
        searchBox.classList.remove('active');
        searchSuggestions.classList.remove('active');
    }
    
    // Close profile dropdown
    if (profileDropdown && profileToggle && !profileDropdown.contains(e.target) && !profileToggle.contains(e.target)) {
        profileDropdown.classList.remove('active');
    }
    
    // Close cart modal
    if (cartModal && cartButton && !cartModal.contains(e.target) && !cartButton.contains(e.target)) {
        cartModal.classList.remove('active');
    }
    
    // Close hamburger menu
    if (navbarNav && hamburger && !navbarNav.contains(e.target) && !hamburger.contains(e.target)) {
        navbarNav.classList.remove('active');
    }
});

// ===== INITIALIZE EVERYTHING =====
document.addEventListener('DOMContentLoaded', function() {
    feather.replace();
    setActiveNavLink();
    initializeMenuData();
    updateCartBadge();
});

// Tambahkan CSS animation untuk highlight
const style = document.createElement('style');
style.textContent = `
    @keyframes pulseHighlight {
        0% { transform: scale(1); }
        50% { transform: scale(1.02); box-shadow: 0 8px 25px rgba(184, 151, 120, 0.3); }
        100% { transform: scale(1); }
    }
`;
document.head.appendChild(style);