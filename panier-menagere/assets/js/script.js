/* ============================================
   PANIER DE LA MÉNAGÈRE - JAVASCRIPT COMPLET
   ============================================ */

// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    
    // Initialisation de toutes les fonctionnalités
    initCartManagement();
    initFormValidation();
    initProductFilters();
    initNotificationSystem();
    initImagePreview();
    initQuantitySpinner();
    initSearchAutocomplete();
    initChartJS();
    initConfirmationDialogs();
    initAddressAutocomplete();
    initStockAlerts();
    
});

// ============================================
// 1. GESTION DU PANIER
// ============================================

function initCartManagement() {
    // Mise à jour des quantités en temps réel
    const quantityInputs = document.querySelectorAll('.cart-quantity');
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            updateCartTotal();
            showNotification('Panier mis à jour', 'success');
        });
    });
    
    // Suppression d'article
    const removeButtons = document.querySelectorAll('.remove-item');
    removeButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (confirm('Supprimer cet article du panier ?')) {
                // La logique de suppression est gérée par le formulaire
                showNotification('Article supprimé', 'info');
            }
        });
    });
}

function updateCartTotal() {
    let total = 0;
    const items = document.querySelectorAll('.cart-item');
    items.forEach(item => {
        const price = parseFloat(item.querySelector('.item-price').dataset.price);
        const quantity = parseInt(item.querySelector('.cart-quantity').value);
        const itemTotal = price * quantity;
        total += itemTotal;
        item.querySelector('.item-total').textContent = formatPrice(itemTotal);
    });
    document.querySelector('.cart-grand-total').textContent = formatPrice(total);
}

// ============================================
// 2. VALIDATION DES FORMULAIRES
// ============================================

function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                showNotification('Veuillez remplir tous les champs obligatoires', 'danger');
            }
            form.classList.add('was-validated');
        });
    });
    
    // Validation email en temps réel
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateEmail(this);
        });
    });
    
    // Validation mot de passe
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            validatePassword(this);
        });
    });
}

function validateEmail(input) {
    const email = input.value;
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!regex.test(email)) {
        input.classList.add('is-invalid');
        return false;
    } else {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
        return true;
    }
}

function validatePassword(input) {
    const password = input.value;
    if (password.length < 6) {
        input.classList.add('is-invalid');
        return false;
    } else {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
        return true;
    }
}

function validatePasswordMatch(password, confirm) {
    if (password.value !== confirm.value) {
        confirm.setCustomValidity('Les mots de passe ne correspondent pas');
        return false;
    } else {
        confirm.setCustomValidity('');
        return true;
    }
}

// ============================================
// 3. FILTRES DES PRODUITS
// ============================================

function initProductFilters() {
    const filterForm = document.getElementById('filter-form');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            applyFilters();
        });
    }
    
    // Filtre prix en temps réel
    const priceRange = document.getElementById('price-range');
    if (priceRange) {
        priceRange.addEventListener('input', function() {
            document.getElementById('price-value').textContent = formatPrice(this.value);
        });
    }
}

function applyFilters() {
    showLoading();
    const formData = new FormData(document.getElementById('filter-form'));
    const params = new URLSearchParams(formData);
    
    fetch(window.location.pathname + '?' + params.toString(), {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.text())
    .then(html => {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newProducts = doc.querySelector('.products-grid');
        if (newProducts) {
            document.querySelector('.products-grid').innerHTML = newProducts.innerHTML;
        }
        hideLoading();
        showNotification('Filtres appliqués', 'success');
    })
    .catch(error => {
        hideLoading();
        showNotification('Erreur lors de l\'application des filtres', 'danger');
    });
}

// ============================================
// 4. SYSTÈME DE NOTIFICATIONS
// ============================================

function initNotificationSystem() {
    // Auto-fermeture des notifications après 5 secondes
    const notifications = document.querySelectorAll('.alert-dismissible');
    notifications.forEach(notif => {
        setTimeout(() => {
            notif.style.opacity = '0';
            setTimeout(() => notif.remove(), 300);
        }, 5000);
    });
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show notification`;
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

// ============================================
// 5. PRÉVISUALISATION D'IMAGE
// ============================================

function initImagePreview() {
    const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
    imageInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    let preview = document.querySelector('.image-preview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.className = 'image-preview mt-2';
                        input.parentNode.appendChild(preview);
                    }
                    preview.innerHTML = `<img src="${event.target.result}" class="img-fluid rounded" alt="Aperçu">`;
                };
                reader.readAsDataURL(file);
            }
        });
    });
}

// ============================================
// 6. SPINNER DE QUANTITÉ
// ============================================

function initQuantitySpinner() {
    const spinners = document.querySelectorAll('.quantity-spinner');
    spinners.forEach(spinner => {
        const input = spinner.querySelector('input');
        const minusBtn = spinner.querySelector('.btn-minus');
        const plusBtn = spinner.querySelector('.btn-plus');
        
        if (minusBtn) {
            minusBtn.addEventListener('click', () => {
                let value = parseInt(input.value);
                if (value > 1) {
                    input.value = value - 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }
        
        if (plusBtn) {
            plusBtn.addEventListener('click', () => {
                let value = parseInt(input.value);
                const max = parseInt(input.max) || 999;
                if (value < max) {
                    input.value = value + 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }
    });
}

// ============================================
// 7. AUTOCOMPLÉTION DE RECHERCHE
// ============================================

function initSearchAutocomplete() {
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                performSearch(this.value);
            }, 300);
        });
    }
}

function performSearch(query) {
    if (query.length < 2) return;
    
    fetch(`/search-products.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            displaySearchResults(data);
        })
        .catch(error => console.error('Erreur:', error));
}

function displaySearchResults(results) {
    const suggestions = document.getElementById('search-suggestions');
    if (!suggestions) return;
    
    if (results.length > 0) {
        suggestions.innerHTML = results.map(result => `
            <div class="suggestion-item" data-id="${result.id}">
                <strong>${escapeHtml(result.nom)}</strong>
                <small>${formatPrice(result.prix)}</small>
            </div>
        `).join('');
        suggestions.style.display = 'block';
    } else {
        suggestions.style.display = 'none';
    }
}

// ============================================
// 8. GRAPHIQUES STATISTIQUES (CHART.JS)
// ============================================

function initChartJS() {
    // Ventes par jour
    const salesChart = document.getElementById('sales-chart');
    if (salesChart && typeof Chart !== 'undefined') {
        new Chart(salesChart, {
            type: 'line',
            data: {
                labels: generateLast7Days(),
                datasets: [{
                    label: 'Ventes (FCFA)',
                    data: getSalesData(),
                    borderColor: '#2c7da0',
                    backgroundColor: 'rgba(44, 125, 160, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
    }
    
    // Répartition des statuts de commandes
    const statusChart = document.getElementById('status-chart');
    if (statusChart && typeof Chart !== 'undefined') {
        new Chart(statusChart, {
            type: 'doughnut',
            data: {
                labels: ['En attente', 'Confirmées', 'En livraison', 'Livrées', 'Annulées'],
                datasets: [{
                    data: getStatusData(),
                    backgroundColor: ['#ffc107', '#17a2b8', '#007bff', '#28a745', '#dc3545']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }
}

function generateLast7Days() {
    const days = [];
    for (let i = 6; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        days.push(date.toLocaleDateString('fr-FR', { weekday: 'short' }));
    }
    return days;
}

function getSalesData() {
    // À remplacer par des données réelles de l'API
    return [1250, 1430, 980, 2100, 1870, 2340, 1980];
}

function getStatusData() {
    // À remplacer par des données réelles
    return [12, 25, 8, 45, 3];
}

// ============================================
// 9. DIALOGUES DE CONFIRMATION
// ============================================

function initConfirmationDialogs() {
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            const message = this.dataset.confirm || 'Êtes-vous sûr de vouloir effectuer cette action ?';
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });
}

// ============================================
// 10. AUTOCOMPLÉTION D'ADRESSE
// ============================================

function initAddressAutocomplete() {
    const addressInput = document.getElementById('address-input');
    if (addressInput) {
        addressInput.addEventListener('blur', function() {
            const address = this.value;
            if (address.length > 5) {
                // Simuler une recherche d'adresse
                suggestAddress(address);
            }
        });
    }
}

function suggestAddress(address) {
    // Intégration API Adresse (Base Adresse Nationale)
    // Exemple avec l'API BAN
    fetch(`https://api-adresse.data.gouv.fr/search/?q=${encodeURIComponent(address)}&limit=5`)
        .then(response => response.json())
        .then(data => {
            if (data.features && data.features.length > 0) {
                displayAddressSuggestions(data.features);
            }
        })
        .catch(error => console.error('Erreur:', error));
}

function displayAddressSuggestions(suggestions) {
    const container = document.getElementById('address-suggestions');
    if (!container) return;
    
    container.innerHTML = suggestions.map(suggestion => `
        <div class="suggestion-item" data-address="${suggestion.properties.label}">
            ${suggestion.properties.label}
        </div>
    `).join('');
    container.style.display = 'block';
}

// ============================================
// 11. ALERTES STOCK
// ============================================

function initStockAlerts() {
    const stockElements = document.querySelectorAll('[data-stock]');
    stockElements.forEach(element => {
        const stock = parseInt(element.dataset.stock);
        if (stock === 0) {
            element.innerHTML += ' <span class="badge bg-danger">Rupture</span>';
        } else if (stock < 5) {
            element.innerHTML += ' <span class="badge bg-warning">Stock bas</span>';
        }
    });
}

// ============================================
// 12. FONCTIONS UTILITAIRES
// ============================================

function formatPrice(price) {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'EUR'
    }).format(price);
}

function showLoading() {
    let loader = document.querySelector('.loading');
    if (!loader) {
        loader = document.createElement('div');
        loader.className = 'loading';
        loader.innerHTML = '<div class="spinner"></div>';
        document.body.appendChild(loader);
    }
    loader.classList.add('active');
}

function hideLoading() {
    const loader = document.querySelector('.loading');
    if (loader) {
        loader.classList.remove('active');
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function getUrlParams() {
    const params = {};
    const queryString = window.location.search;
    const urlParams = new URLSearchParams(queryString);
    for (const [key, value] of urlParams) {
        params[key] = value;
    }
    return params;
}

function updateUrlParams(params) {
    const url = new URL(window.location.href);
    for (const [key, value] of Object.entries(params)) {
        if (value) {
            url.searchParams.set(key, value);
        } else {
            url.searchParams.delete(key);
        }
    }
    window.history.pushState({}, '', url);
}

// ============================================
// 13. GESTION DU THEME (CLAIR/SOMBRE)
// ============================================

function initTheme() {
    const theme = localStorage.getItem('theme') || 'light';
    applyTheme(theme);
    
    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const newTheme = document.body.classList.contains('dark-theme') ? 'light' : 'dark';
            applyTheme(newTheme);
            localStorage.setItem('theme', newTheme);
        });
    }
}

function applyTheme(theme) {
    if (theme === 'dark') {
        document.body.classList.add('dark-theme');
    } else {
        document.body.classList.remove('dark-theme');
    }
}

// ============================================
// 14. EXPORT DE DONNÉES (CSV/PDF)
// ============================================

function exportToCSV(data, filename = 'export.csv') {
    const csv = convertToCSV(data);
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', filename);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function convertToCSV(data) {
    const headers = Object.keys(data[0]);
    const rows = data.map(obj => headers.map(header => JSON.stringify(obj[header] || '')).join(','));
    return [headers.join(','), ...rows].join('\n');
}

// ============================================
// 15. RECHERCHE EN TEMPS RÉEL
// ============================================

function initRealTimeSearch() {
    const searchInput = document.getElementById('real-time-search');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(function() {
            filterTable(this.value);
        }, 300));
    }
}

function filterTable(searchTerm) {
    const rows = document.querySelectorAll('table tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(searchTerm.toLowerCase())) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ============================================
// 16. INITIALISATION DES OUTILS
// ============================================

// Tooltips Bootstrap
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});

// Popovers Bootstrap
var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
    return new bootstrap.Popover(popoverTriggerEl);
});

// ============================================
// 17. GESTION DES ERREURS AJAX
// ============================================

window.addEventListener('unhandledrejection', function(event) {
    console.error('Promesse non gérée:', event.reason);
    showNotification('Une erreur est survenue', 'danger');
});

// ============================================
// 18. MISE À JOUR AUTOMATIQUE DES PRIX
// ============================================

function updatePrices() {
    const priceElements = document.querySelectorAll('[data-price-raw]');
    priceElements.forEach(element => {
        const rawPrice = parseFloat(element.dataset.priceRaw);
        element.textContent = formatPrice(rawPrice);
    });
}

// Exécuter au chargement
updatePrices();