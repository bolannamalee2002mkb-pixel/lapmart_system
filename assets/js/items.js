// Item Management JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeItemManagement();
});

function initializeItemManagement() {
    // Delete item handlers
    const deleteButtons = document.querySelectorAll('.delete-item');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const itemId = this.getAttribute('data-id');
            confirmDeleteItem(itemId);
        });
    });

    // Image preview
    const imageInput = document.querySelector('input[name="thumbnail"]');
    if (imageInput) {
        imageInput.addEventListener('change', function(e) {
            previewImage(e.target);
        });
    }

    // Form validation
    const itemForm = document.querySelector('form[method="POST"]');
    if (itemForm && itemForm.querySelector('input[name="title"]')) {
        itemForm.addEventListener('submit', function(e) {
            if (!validateItemForm(this)) {
                e.preventDefault();
            }
        });
    }

    // Auto-format price inputs
    const priceInputs = document.querySelectorAll('input[name="price_lkr"]');
    priceInputs.forEach(input => {
        input.addEventListener('blur', function() {
            formatPriceDisplay(this);
        });
    });

    // Stock quantity warnings
    checkStockLevels();
}

function confirmDeleteItem(itemId) {
    if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
        return;
    }

    const loadingOverlay = showLoadingOverlay('Deleting item...');

    fetch(`api_items.php?action=delete&id=${itemId}`, {
        method: 'GET'
    })
    .then(response => response.json())
    .then(data => {
        hideLoadingOverlay(loadingOverlay);
        
        if (data.status === 'success') {
            showAlert('success', data.message);
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showAlert('danger', data.message || 'Failed to delete item');
        }
    })
    .catch(error => {
        hideLoadingOverlay(loadingOverlay);
        console.error('Error:', error);
        showAlert('danger', 'Connection error. Please try again.');
    });
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            let preview = document.querySelector('.preview-img');
            if (!preview) {
                preview = document.createElement('img');
                preview.className = 'preview-img mt-3';
                input.parentElement.appendChild(preview);
            }
            preview.src = e.target.result;
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

function validateItemForm(form) {
    const title = form.querySelector('input[name="title"]').value.trim();
    const brand = form.querySelector('input[name="brand"]').value.trim();
    const price = parseInt(form.querySelector('input[name="price_lkr"]').value);
    const stock = parseInt(form.querySelector('input[name="stock_quantity"]').value);

    if (title.length < 3) {
        showAlert('warning', 'Title must be at least 3 characters long');
        return false;
    }

    if (brand.length < 2) {
        showAlert('warning', 'Brand is required');
        return false;
    }

    if (isNaN(price) || price <= 0) {
        showAlert('warning', 'Price must be greater than 0');
        return false;
    }

    if (isNaN(stock) || stock < 0) {
        showAlert('warning', 'Stock cannot be negative');
        return false;
    }

    return true;
}

function formatPriceDisplay(input) {
    const value = parseInt(input.value);
    if (!isNaN(value)) {
        input.value = value;
    }
}

function checkStockLevels() {
    const stockBadges = document.querySelectorAll('.badge');
    stockBadges.forEach(badge => {
        const text = badge.textContent.trim();
        const match = text.match(/(\d+)\s*units?/i);
        if (match) {
            const quantity = parseInt(match[1]);
            if (quantity === 0) {
                badge.classList.remove('bg-success', 'bg-warning');
                badge.classList.add('bg-danger');
            } else if (quantity < 5) {
                badge.classList.remove('bg-success', 'bg-danger');
                badge.classList.add('bg-warning');
            }
        }
    });
}

function showLoadingOverlay(message = 'Loading...') {
    const overlay = document.createElement('div');
    overlay.className = 'loading-overlay';
    overlay.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-light mb-3" style="width: 3rem; height: 3rem;"></div>
            <div class="text-white fs-5">${message}</div>
        </div>
    `;
    document.body.appendChild(overlay);
    return overlay;
}

function hideLoadingOverlay(overlay) {
    if (overlay && overlay.parentElement) {
        overlay.remove();
    }
}

function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3`;
    alertDiv.style.zIndex = '9999';
    alertDiv.style.minWidth = '300px';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alertDiv);

    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Quick stock update function
function updateStock(itemId, quantity) {
    const formData = new FormData();
    formData.append('id', itemId);
    formData.append('quantity', quantity);

    fetch('api_items.php?action=update_stock', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            showAlert('success', 'Stock updated successfully');
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('danger', 'Failed to update stock');
    });
}

// Add loading overlay styles
const style = document.createElement('style');
style.textContent = `
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 99999;
    }
`;
document.head.appendChild(style);
