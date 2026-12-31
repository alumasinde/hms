function dispensePrescription(id) {
    if (!confirm('Are you sure you want to dispense this prescription?')) {
        return;
    }
    
    showLoading();
    
    fetch(`${BASE_URL}pharmacy/dispense/${id}`, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showNotification('Prescription dispensed successfully', 'success');
            document.getElementById(`prescription-${id}`)?.remove();
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('A connection error occurred', 'error');
    });
}

// Auto-refresh the waiting queue (optional)
setInterval(() => {
    if (window.location.pathname.includes('pharmacy/queue')) {
        location.reload();
    }
}, 60000); // every minute