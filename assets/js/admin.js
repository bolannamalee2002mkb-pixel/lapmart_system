document.addEventListener('DOMContentLoaded', function() {
    initializeDataTables();
    initializeModals();
});

function initializeDataTables() {
    const tables = document.querySelectorAll('table');
    tables.forEach(table => {
        makeTableSortable(table);
    });
}

function initializeModals() {
    const detailsModals = document.querySelectorAll('[data-bs-toggle="modal"]');
    detailsModals.forEach(btn => {
        btn.addEventListener('click', function() {
            const assessmentId = this.getAttribute('data-assessment-id');
            if (assessmentId) {
                loadAssessmentDetails(assessmentId);
            }
        });
    });
}

function makeTableSortable(table) {
    const headers = table.querySelectorAll('thead th');
    headers.forEach((header, index) => {
        header.style.cursor = 'pointer';
        header.addEventListener('click', function() {
            sortTable(table, index);
        });
    });
}

function sortTable(table, columnIndex) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        const cellA = a.cells[columnIndex].textContent.trim();
        const cellB = b.cells[columnIndex].textContent.trim();
        
        if (!isNaN(cellA) && !isNaN(cellB)) {
            return parseFloat(cellA) - parseFloat(cellB);
        }
        
        return cellA.localeCompare(cellB);
    });
    
    rows.forEach(row => tbody.appendChild(row));
}

function loadAssessmentDetails(assessmentId) {
    const modalBody = document.getElementById('modalBody');
    
    if (!modalBody) return;
    
    modalBody.innerHTML = '<p class="text-center"><span class="spinner-border spinner-border-sm"></span> Loading...</p>';
    
    fetch(`api_admin.php?action=get_assessment&id=${assessmentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                displayAssessmentDetails(data.data);
            } else {
                modalBody.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            modalBody.innerHTML = '<div class="alert alert-danger">Failed to load assessment details</div>';
        });
}

function displayAssessmentDetails(assessment) {
    const modalBody = document.getElementById('modalBody');
    
    const predictionData = JSON.parse(assessment.prediction_result);
    const satScore = (assessment.customer_satisfaction * 100).toFixed(1);
    const recScore = (assessment.recommendation_score * 100).toFixed(1);
    
    const html = `
        <div class="assessment-details">
            <h6 class="fw-bold mb-3">Customer Information</h6>
            <div class="row mb-3">
                <div class="col-6">
                    <p><strong>Name:</strong><br>${escapeHtml(assessment.name)}</p>
                </div>
                <div class="col-6">
                    <p><strong>Email:</strong><br>${escapeHtml(assessment.email)}</p>
                </div>
            </div>
            
            <hr>
            
            <h6 class="fw-bold mb-3">Assessment Details</h6>
            <div class="row mb-3">
                <div class="col-6">
                    <p><strong>Age Group:</strong> ${escapeHtml(assessment.customer_age_group)}</p>
                    <p><strong>Occupation:</strong> ${escapeHtml(assessment.occupation)}</p>
                    <p><strong>Experience:</strong> ${escapeHtml(assessment.customer_experience)}</p>
                </div>
                <div class="col-6">
                    <p><strong>Usage:</strong> ${escapeHtml(assessment.intended_usage)}</p>
                    <p><strong>Budget Range:</strong> ${escapeHtml(assessment.budget_range)}</p>
                    <p><strong>Daily Hours:</strong> ${escapeHtml(assessment.daily_hours)}</p>
                </div>
            </div>
            
            <hr>
            
            <h6 class="fw-bold mb-3">Laptop Configuration</h6>
            <div class="row mb-3">
                <div class="col-6">
                    <p><strong>Brand:</strong> ${escapeHtml(assessment.brand)}</p>
                    <p><strong>Processor:</strong> ${escapeHtml(assessment.processor)}</p>
                    <p><strong>RAM:</strong> ${assessment.ram_gb} GB</p>
                    <p><strong>Storage:</strong> ${assessment.storage_size_gb} GB (${escapeHtml(assessment.storage_type)})</p>
                </div>
                <div class="col-6">
                    <p><strong>Graphics Card:</strong> ${escapeHtml(assessment.graphics_card)}</p>
                    <p><strong>Screen Size:</strong> ${assessment.screen_size_inches}"</p>
                    <p><strong>Operating System:</strong> ${escapeHtml(assessment.operating_system)}</p>
                    <p><strong>Warranty:</strong> ${assessment.warranty_years} year(s)</p>
                </div>
            </div>
            
            <hr>
            
            <h6 class="fw-bold mb-3">ML Prediction Scores</h6>
            <div class="row text-center">
                <div class="col-6">
                    <div class="bg-success bg-opacity-10 p-3 rounded">
                        <p class="text-muted mb-2">Satisfaction Score</p>
                        <p class="h4 fw-bold text-success">${satScore}%</p>
                    </div>
                </div>
                <div class="col-6">
                    <div class="bg-info bg-opacity-10 p-3 rounded">
                        <p class="text-muted mb-2">Recommendation Score</p>
                        <p class="h4 fw-bold text-info">${recScore}%</p>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <p class="text-muted small">
                <strong>Recorded:</strong> ${new Date(assessment.created_at).toLocaleString()}
            </p>
        </div>
    `;
    
    modalBody.innerHTML = html;
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}
