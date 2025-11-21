// Query Management JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeQueryManagement();
});

function initializeQueryManagement() {
    // Auto-refresh for open queries (every 30 seconds)
    if (window.location.pathname.includes('queries.php')) {
        const statusFilter = new URLSearchParams(window.location.search).get('status');
        if (statusFilter === 'open') {
            setInterval(() => {
                checkForNewQueries();
            }, 30000);
        }
    }

    // Character counter for message textarea
    const messageTextarea = document.querySelector('textarea[name="message"]');
    if (messageTextarea) {
        addCharacterCounter(messageTextarea);
    }

    const replyTextarea = document.querySelector('textarea[name="admin_reply"]');
    if (replyTextarea) {
        addCharacterCounter(replyTextarea);
    }

    // Quick status update buttons
    const statusSelects = document.querySelectorAll('select[name="status"]');
    statusSelects.forEach(select => {
        select.addEventListener('change', function() {
            highlightStatusChange(this);
        });
    });

    // Reply form validation
    const replyForm = document.querySelector('form[method="post"]');
    if (replyForm && replyForm.querySelector('textarea[name="admin_reply"]')) {
        replyForm.addEventListener('submit', function(e) {
            if (!validateReplyForm(this)) {
                e.preventDefault();
            }
        });
    }

    // Priority badges click to expand
    const queryCards = document.querySelectorAll('.query-card');
    queryCards.forEach(card => {
        card.style.cursor = 'pointer';
    });
}

function checkForNewQueries() {
    fetch('api_queries.php?action=count_new')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success' && data.count > 0) {
                showNotification(`${data.count} new query(ies) received`);
            }
        })
        .catch(error => console.error('Error checking queries:', error));
}

function addCharacterCounter(textarea) {
    const counter = document.createElement('small');
    counter.className = 'text-muted d-block mt-1';
    counter.textContent = `0 characters`;
    textarea.parentElement.appendChild(counter);

    textarea.addEventListener('input', function() {
        const length = this.value.length;
        counter.textContent = `${length} character${length !== 1 ? 's' : ''}`;
        
        if (length < 10) {
            counter.classList.add('text-danger');
            counter.classList.remove('text-success');
        } else {
            counter.classList.add('text-success');
            counter.classList.remove('text-danger');
        }
    });
}

function highlightStatusChange(select) {
    select.style.backgroundColor = '#fff3cd';
    setTimeout(() => {
        select.style.backgroundColor = '';
    }, 1000);
}

function validateReplyForm(form) {
    const reply = form.querySelector('textarea[name="admin_reply"]').value.trim();

    if (reply.length < 10) {
        showAlert('warning', 'Reply must be at least 10 characters long');
        return false;
    }

    if (reply.length > 5000) {
        showAlert('warning', 'Reply is too long. Maximum 5000 characters.');
        return false;
    }

    return true;
}

function updateQueryStatus(queryId, status) {
    const formData = new FormData();
    formData.append('id', queryId);
    formData.append('status', status);

    fetch('api_queries.php?action=update_status', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            showAlert('success', 'Status updated successfully');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('danger', 'Failed to update status');
    });
}

function deleteQuery(queryId) {
    if (!confirm('Are you sure you want to delete this query?')) {
        return;
    }

    fetch(`api_queries.php?action=delete&id=${queryId}`, {
        method: 'GET'
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            showAlert('success', 'Query deleted successfully');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('danger', 'Failed to delete query');
    });
}

function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'alert alert-info position-fixed bottom-0 end-0 m-3';
    notification.style.zIndex = '9999';
    notification.innerHTML = `
        <i class="bi bi-bell-fill me-2"></i>${message}
    `;
    document.body.appendChild(notification);

    setTimeout(() => {
        notification.remove();
    }, 5000);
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
