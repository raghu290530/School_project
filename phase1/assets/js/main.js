// CTEF Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    
    // Subject selection with Tamil level
    const subjectCheckboxes = document.querySelectorAll('.subject-checkbox-input');
    
    subjectCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const subjectId = this.value;
            const tamilLevelDiv = document.getElementById('tamil-level-' + subjectId);
            
            if (tamilLevelDiv) {
                if (this.checked) {
                    tamilLevelDiv.style.display = 'block';
                    tamilLevelDiv.querySelector('select').required = true;
                } else {
                    tamilLevelDiv.style.display = 'none';
                    tamilLevelDiv.querySelector('select').required = false;
                    tamilLevelDiv.querySelector('select').value = '';
                }
            }
            
            calculateTotalFee();
        });
    });
    
    // Calculate total fee
    function calculateTotalFee() {
        let total = 0;
        const checkedBoxes = document.querySelectorAll('.subject-checkbox-input:checked');
        
        checkedBoxes.forEach(checkbox => {
            const fee = parseFloat(checkbox.dataset.fee) || 0;
            total += fee;
        });
        
        const totalElement = document.getElementById('total-fee');
        if (totalElement) {
            totalElement.textContent = total.toFixed(2) + ' €';
        }
    }
    
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // Confirm delete actions
    const deleteButtons = document.querySelectorAll('.btn-delete');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                event.preventDefault();
            }
        });
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Search functionality
    const searchInput = document.getElementById('search-input');
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('.searchable-row');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
    
    // Print functionality
    const printButtons = document.querySelectorAll('.btn-print');
    
    printButtons.forEach(button => {
        button.addEventListener('click', function() {
            window.print();
        });
    });
    
    // Date validation
    const dateInputs = document.querySelectorAll('input[type="date"]');
    
    dateInputs.forEach(input => {
        if (input.hasAttribute('data-min-age')) {
            const minAge = parseInt(input.getAttribute('data-min-age'));
            const maxDate = new Date();
            maxDate.setFullYear(maxDate.getFullYear() - minAge);
            input.max = maxDate.toISOString().split('T')[0];
        }
    });
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
});

// Export to CSV function
function exportToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const csvRow = [];
        cols.forEach(col => {
            csvRow.push('"' + col.textContent.trim().replace(/"/g, '""') + '"');
        });
        csv.push(csvRow.join(','));
    });
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', filename + '.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
