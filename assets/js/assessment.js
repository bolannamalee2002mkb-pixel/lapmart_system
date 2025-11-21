let currentStep = 1;
const totalSteps = 4;
let assessmentData = null;

document.addEventListener('DOMContentLoaded', function() {
    showStep(currentStep);
    
    document.getElementById('nextBtn').addEventListener('click', function() {
        if (validateStep(currentStep)) {
            if (currentStep < totalSteps) {
                currentStep++;
                showStep(currentStep);
            }
        }
    });
    
    document.getElementById('prevBtn').addEventListener('click', function() {
        if (currentStep > 1) {
            currentStep--;
            showStep(currentStep);
        }
    });
    
    document.getElementById('assessmentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        if (validateStep(totalSteps)) {
            submitAssessment();
        }
    });
});

function showStep(step) {
    const sections = document.querySelectorAll('.form-section');
    const stepItems = document.querySelectorAll('.step-item');
    
    sections.forEach((section, index) => {
        if (index + 1 === step) {
            section.classList.add('active');
        } else {
            section.classList.remove('active');
        }
    });
    
    stepItems.forEach((item, index) => {
        if (index + 1 < step) {
            item.classList.add('completed');
            item.classList.remove('active');
        } else if (index + 1 === step) {
            item.classList.add('active');
            item.classList.remove('completed');
        } else {
            item.classList.remove('active', 'completed');
        }
    });
    
    const progress = (step / totalSteps) * 100;
    document.getElementById('progressFill').style.width = progress + '%';
    
    document.getElementById('prevBtn').style.display = step === 1 ? 'none' : 'inline-block';
    document.getElementById('nextBtn').style.display = step === totalSteps ? 'none' : 'inline-block';
    document.getElementById('submitBtn').style.display = step === totalSteps ? 'inline-block' : 'none';
}

function validateStep(step) {
    const currentSection = document.querySelector(`.form-section[data-step="${step}"]`);
    const inputs = currentSection.querySelectorAll('input[required], select[required]');
    
    let isValid = true;
    inputs.forEach(input => {
        if (!input.value || (input.type === 'select-multiple' && input.selectedOptions.length === 0)) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
    });
    
    if (!isValid) {
        alert('Please fill all required fields');
    }
    
    return isValid;
}

function submitAssessment() {
    const formData = new FormData(document.getElementById('assessmentForm'));
    const data = {};
    
    formData.forEach((value, key) => {
        if (key.endsWith('[]')) {
            const cleanKey = key.slice(0, -2);
            if (!data[cleanKey]) {
                data[cleanKey] = [];
            }
            data[cleanKey].push(value);
        } else {
            data[key] = value;
        }
    });
    
    data.ram_gb = parseInt(data.ram_gb);
    data.storage_size_gb = parseInt(data.storage_size_gb);
    data.screen_size_inches = parseFloat(data.screen_size_inches);
    data.warranty_years = parseInt(data.warranty_years);
    data.price_lkr = parseInt(data.price_lkr);
    
    document.getElementById('loadingOverlay').classList.add('active');
    
    $.ajax({
        url: 'api_assessment.php',
        method: 'POST',
        data: JSON.stringify(data),
        contentType: 'application/json',
        dataType: 'json',
        success: function(response) {
            document.getElementById('loadingOverlay').classList.remove('active');
            
            if (response.status === 'success') {
                displayResults(response.data);
                document.getElementById('assessmentForm').parentElement.parentElement.classList.add('d-none');
                document.getElementById('resultsSection').classList.remove('d-none');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr, status, error) {
            document.getElementById('loadingOverlay').classList.remove('active');
            console.error('API Error:', xhr.status, xhr.responseText);
            
            let errorMessage = 'Failed to process assessment. Please try again.';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) {
                    errorMessage = response.message;
                }
            } catch(e) {
                console.error('Could not parse error response');
            }
            
            alert(errorMessage);
        }
    });
}

function displayResults(data) {
    assessmentData = data;
    
    const satisfactionScore = ((data.customer_satisfaction / 5) * 100).toFixed(1);
    const recommendationScore = ((data.recommendation_score / 5) * 100).toFixed(1);
    
    const html = `
        <style>
            .results-wrapper {
                max-width: 900px;
                margin: 0 auto;
                padding: 20px;
            }
            
            .stat-card-result {
                background: white;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                padding: 1.5rem;
                box-shadow: 0 1px 3px rgba(0,0,0,0.04);
                margin-bottom: 1rem;
                transition: all 0.2s ease;
            }
            
            .stat-card-result:hover {
                box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            }
            
            .score-header-text {
                font-size: 0.7rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #6c757d;
                margin-bottom: 0.5rem;
            }
            
            .score-number {
                font-size: 2.5rem;
                font-weight: 800;
                color: #212529;
                line-height: 1;
                margin-bottom: 0.25rem;
            }
            
            .score-label-text {
                font-size: 0.85rem;
                color: #6c757d;
                margin-bottom: 0.75rem;
            }
            
            .progress-bar-clean {
                height: 4px;
                background: #e9ecef;
                border-radius: 2px;
                overflow: hidden;
            }
            
            .progress-bar-clean .fill {
                height: 100%;
                background: #212529;
                border-radius: 2px;
                transition: width 1s ease-out;
            }
            
            .summary-card {
                background: white;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                padding: 1.5rem;
                box-shadow: 0 1px 3px rgba(0,0,0,0.04);
                margin-bottom: 1rem;
            }
            
            .summary-title {
                font-size: 0.85rem;
                font-weight: 700;
                color: #212529;
                margin-bottom: 1rem;
                padding-bottom: 0.5rem;
                border-bottom: 1px solid #e9ecef;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .info-row {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                gap: 1rem;
            }
            
            .info-item {
                padding: 0.75rem;
                background: #f8f9fa;
                border-radius: 6px;
                border-left: 2px solid #212529;
            }
            
            .info-label {
                font-size: 0.65rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                color: #6c757d;
                margin-bottom: 0.25rem;
            }
            
            .info-value {
                font-size: 0.9rem;
                font-weight: 600;
                color: #212529;
            }
            
            .id-card {
                background: #212529;
                color: white;
                border-radius: 8px;
                padding: 1.25rem;
                text-align: center;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
                margin-bottom: 1rem;
            }
            
            .id-label {
                font-size: 0.65rem;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #adb5bd;
                margin-bottom: 0.25rem;
            }
            
            .id-number {
                font-size: 1.5rem;
                font-weight: 700;
                letter-spacing: 1px;
            }
            
            .ai-trigger-section {
                text-align: center;
                margin: 1.5rem 0;
            }
            
            .btn-ai-analyze {
                padding: 0.65rem 1.75rem;
                border: 1px solid #212529;
                background: white;
                color: #212529;
                border-radius: 6px;
                font-size: 0.8rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                cursor: pointer;
                transition: all 0.2s ease;
            }
            
            .btn-ai-analyze:hover {
                background: #212529;
                color: white;
            }
            
            .btn-ai-analyze:disabled {
                opacity: 0.5;
                cursor: not-allowed;
            }
            
            .ai-results-section {
                display: none;
                margin-top: 1.5rem;
            }
            
            .ai-results-section.active {
                display: block;
            }
            
            .ai-reasoning-box {
                background: #f8f9fa;
                border-left: 3px solid #212529;
                padding: 1.25rem;
                margin-bottom: 1.5rem;
                border-radius: 6px;
            }
            
            .ai-reasoning-title {
                font-size: 0.7rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #212529;
                margin-bottom: 0.75rem;
            }
            
            .ai-reasoning-text {
                line-height: 1.6;
                color: #495057;
                white-space: pre-wrap;
                font-size: 0.85rem;
            }
            
            .action-buttons {
                display: flex;
                gap: 0.75rem;
                justify-content: center;
                margin-top: 1.5rem;
            }
            
            .btn-clean {
                padding: 0.65rem 1.75rem;
                border-radius: 6px;
                font-weight: 600;
                text-decoration: none;
                transition: all 0.2s ease;
                border: 1px solid #212529;
                font-size: 0.8rem;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }
            
            .btn-primary-clean {
                background: #212529;
                color: white;
            }
            
            .btn-primary-clean:hover {
                background: #000;
            }
            
            .btn-secondary-clean {
                background: white;
                color: #212529;
            }
            
            .btn-secondary-clean:hover {
                background: #f8f9fa;
            }
        </style>
        
        <div class="results-wrapper">
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <div class="stat-card-result">
                        <div class="score-header-text">Customer Satisfaction</div>
                        <div class="score-number">${parseInt(satisfactionScore)}%</div>
                        <div class="score-label-text">${getSatisfactionLevel(satisfactionScore)}</div>
                        <div class="progress-bar-clean">
                            <div class="fill" style="width: ${satisfactionScore}%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="stat-card-result">
                        <div class="score-header-text">Recommendation Score</div>
                        <div class="score-number">${parseInt(recommendationScore)}%</div>
                        <div class="score-label-text">${data.recommendation_level}</div>
                        <div class="progress-bar-clean">
                            <div class="fill" style="width: ${recommendationScore}%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="summary-card">
                <div class="summary-title">Configuration Summary</div>
                <div class="info-row">
                    <div class="info-item">
                        <div class="info-label">Age Group</div>
                        <div class="info-value">${data.customer_age_group}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Occupation</div>
                        <div class="info-value">${data.occupation}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Usage Type</div>
                        <div class="info-value">${data.intended_usage}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Brand</div>
                        <div class="info-value">${data.brand}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Processor</div>
                        <div class="info-value">${data.processor}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">RAM</div>
                        <div class="info-value">${data.ram_gb} GB</div>
                    </div>
                </div>
            </div>
            
            <div class="id-card">
                <div class="id-label">Assessment ID</div>
                <div class="id-number">#${String(data.assessment_id).padStart(6, '0')}</div>
            </div>
            
            <div class="ai-trigger-section">
                <button id="aiAnalyzeBtn" class="btn-ai-analyze" onclick="getAIRecommendations()">
                    Get AI Recommendations
                </button>
            </div>
            
            <div id="aiResultsContainer" class="ai-results-section"></div>
            
            <div class="action-buttons">
                <a href="dashboard.php" class="btn-clean btn-primary-clean">Back to Dashboard</a>
                <a href="assessment.php" class="btn-clean btn-secondary-clean">New Assessment</a>
            </div>
        </div>
    `;
    
    document.getElementById('predictionResult').innerHTML = html;
}


function getAIRecommendations() {
    if (!assessmentData || !assessmentData.assessment_id) {
        alert('Assessment data unavailable');
        return;
    }
    
    const btn = document.getElementById('aiAnalyzeBtn');
    const originalText = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = 'Analyzing...';
    
    $.ajax({
        url: 'api_ollama_recommend.php',
        method: 'POST',
        data: JSON.stringify({assessment_id: assessmentData.assessment_id}),
        contentType: 'application/json',
        dataType: 'json',
        success: function(response) {
            btn.disabled = false;
            btn.innerHTML = 'Analysis Complete';
            
            if (response.success) {
                displayAIResults(response);
            } else {
                alert('Error: ' + (response.message || 'Failed'));
                btn.innerHTML = originalText;
            }
        },
        error: function(xhr, status, error) {
            btn.disabled = false;
            btn.innerHTML = originalText;
            console.error('AI Error:', xhr.status, xhr.responseText);
            alert('Failed to get AI recommendations. Ensure Ollama is running.');
        }
    });
}

function displayAIResults(data) {
    let html = `
        <style>
            .ai-section-divider {
                height: 1px;
                background: #dee2e6;
                margin: 2rem 0 1.5rem;
            }
            
            .ai-reasoning-box {
                background: white;
                border: 1px solid #dee2e6;
                border-radius: 8px;
                padding: 1.25rem;
                margin-bottom: 2rem;
            }
            
            .ai-reasoning-title {
                font-size: 0.7rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #6c757d;
                margin-bottom: 0.75rem;
            }
            
            .ai-reasoning-text {
                line-height: 1.6;
                color: #495057;
                white-space: pre-wrap;
                font-size: 0.85rem;
            }
            
            .recommendations-header {
                text-align: center;
                margin-bottom: 1.5rem;
            }
            
            .recommendations-title {
                font-size: 0.7rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 1px;
                color: #6c757d;
                margin-bottom: 0.25rem;
            }
            
            .recommendations-subtitle {
                font-size: 1.1rem;
                font-weight: 800;
                color: #212529;
            }
            
            .laptop-compact-card {
                background: white;
                border: 1px solid #dee2e6;
                border-radius: 8px;
                overflow: hidden;
                margin-bottom: 1.25rem;
                transition: all 0.2s ease;
                display: grid;
                grid-template-columns: 180px 1fr;
                gap: 0;
            }
            
            .laptop-compact-card:hover {
                border-color: #212529;
                box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            }
            
            .laptop-image-section {
                background: #f8f9fa;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1.25rem;
                border-right: 1px solid #dee2e6;
                position: relative;
            }
            
            .laptop-rank-overlay {
                position: absolute;
                top: 0.5rem;
                left: 0.5rem;
                background: #212529;
                color: white;
                padding: 0.25rem 0.5rem;
                border-radius: 4px;
                font-size: 0.65rem;
                font-weight: 700;
                letter-spacing: 0.3px;
            }
            
            .laptop-image {
                width: 100%;
                height: 140px;
                object-fit: contain;
            }
            
            .laptop-image-placeholder {
                width: 100%;
                height: 140px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #e9ecef;
                border-radius: 4px;
                color: #6c757d;
                font-size: 2.5rem;
                font-weight: 200;
            }
            
            .laptop-info-section {
                padding: 1.25rem;
                display: flex;
                flex-direction: column;
            }
            
            .laptop-title {
                font-size: 1rem;
                font-weight: 700;
                color: #212529;
                margin-bottom: 0.25rem;
                line-height: 1.2;
            }
            
            .laptop-meta {
                font-size: 0.75rem;
                color: #6c757d;
                font-weight: 500;
                margin-bottom: 0.75rem;
            }
            
            .laptop-price {
                font-size: 1.4rem;
                font-weight: 800;
                color: #212529;
                letter-spacing: -0.5px;
                margin-bottom: 0.75rem;
            }
            
            .laptop-specs {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 0.5rem;
                margin-bottom: 0.75rem;
            }
            
            .spec-box {
                background: #f8f9fa;
                border: 1px solid #e9ecef;
                border-radius: 4px;
                padding: 0.5rem;
                text-align: center;
                transition: all 0.2s ease;
            }
            
            .spec-box:hover {
                background: white;
                border-color: #212529;
            }
            
            .spec-label {
                font-size: 0.6rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                color: #6c757d;
                margin-bottom: 0.25rem;
            }
            
            .spec-value {
                font-size: 0.75rem;
                font-weight: 700;
                color: #212529;
                line-height: 1.2;
            }
            
            .laptop-footer {
                margin-top: auto;
                display: flex;
                gap: 0.75rem;
                align-items: center;
            }
            
            .btn-view-laptop {
                flex: 1;
                padding: 0.6rem 1.25rem;
                background: #212529;
                color: white;
                border: 1px solid #212529;
                border-radius: 6px;
                font-size: 0.75rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                text-decoration: none;
                text-align: center;
                transition: all 0.2s ease;
            }
            
            .btn-view-laptop:hover {
                background: #000;
                color: white;
            }
            
            .stock-badge {
                padding: 0.4rem 0.75rem;
                background: #e9ecef;
                border: 1px solid #dee2e6;
                border-radius: 4px;
                font-size: 0.65rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                color: #495057;
            }
            
            @media (max-width: 768px) {
                .laptop-compact-card {
                    grid-template-columns: 1fr;
                }
                
                .laptop-image-section {
                    border-right: none;
                    border-bottom: 1px solid #dee2e6;
                }
                
                .laptop-specs {
                    grid-template-columns: repeat(2, 1fr);
                }
            }
        </style>
        
        <div class="ai-section-divider"></div>
        
        <div class="ai-reasoning-box">
            <div class="ai-reasoning-title">AI Analysis</div>
            <div class="ai-reasoning-text">${escapeHtml(data.ai_reasoning)}</div>
        </div>
        
        <div class="recommendations-header">
            <div class="recommendations-title">Recommended For You</div>
            <div class="recommendations-subtitle">Your Personalized Selections</div>
        </div>
    `;
    
    data.recommendations.forEach((laptop, index) => {
        const imageUrl = laptop.thumbnail ? `../assets/uploads/${laptop.thumbnail}` : null;
        
        html += `
            <div class="laptop-compact-card">
                <div class="laptop-image-section">
                    <div class="laptop-rank-overlay">#${index + 1}</div>
                    ${imageUrl ? 
                        `<img src="${imageUrl}" alt="${escapeHtml(laptop.title)}" class="laptop-image">` :
                        `<div class="laptop-image-placeholder">${index + 1}</div>`
                    }
                </div>
                
                <div class="laptop-info-section">
                    <h3 class="laptop-title">${escapeHtml(laptop.title)}</h3>
                    <div class="laptop-meta">${escapeHtml(laptop.brand)} ${escapeHtml(laptop.model)}</div>
                    <div class="laptop-price">LKR ${laptop.price.toLocaleString()}</div>
                    
                    <div class="laptop-specs">
                        <div class="spec-box">
                            <div class="spec-label">Processor</div>
                            <div class="spec-value">${escapeHtml(laptop.processor)}</div>
                        </div>
                        <div class="spec-box">
                            <div class="spec-label">RAM</div>
                            <div class="spec-value">${laptop.ram} GB</div>
                        </div>
                        <div class="spec-box">
                            <div class="spec-label">Storage</div>
                            <div class="spec-value">${laptop.storage} GB</div>
                        </div>
                        <div class="spec-box">
                            <div class="spec-label">Graphics</div>
                            <div class="spec-value">${escapeHtml(laptop.gpu)}</div>
                        </div>
                        <div class="spec-box">
                            <div class="spec-label">Display</div>
                            <div class="spec-value">${laptop.screen_size}"</div>
                        </div>
                        <div class="spec-box">
                            <div class="spec-label">Type</div>
                            <div class="spec-value">${laptop.storage_type}</div>
                        </div>
                    </div>
                    
                    <div class="laptop-footer">
                        <a href="item_details.php?id=${laptop.id}" class="btn-view-laptop">View Details</a>
                        <div class="stock-badge">${laptop.stock} Stock</div>
                    </div>
                </div>
            </div>
        `;
    });
    
    const container = document.getElementById('aiResultsContainer');
    container.innerHTML = html;
    container.classList.add('active');
    container.scrollIntoView({ behavior: 'smooth', block: 'start' });
}



function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function getSatisfactionLevel(score) {
    if (score >= 80) return "Highly Satisfied";
    if (score >= 60) return "Satisfied";
    if (score >= 40) return "Neutral";
    if (score >= 20) return "Dissatisfied";
    return "Highly Dissatisfied";
}
