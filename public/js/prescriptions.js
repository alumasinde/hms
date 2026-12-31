let medicineIndex = 1;

document.addEventListener('DOMContentLoaded', function() {
    const addBtn = document.getElementById('addMedicine');
    if (addBtn) {
        addBtn.addEventListener('click', addMedicineRow);
    }
    
    // Remove a medicine row
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-medicine')) {
            e.target.closest('.medicine-item').remove();
        }
    });
});

function addMedicineRow() {
    const container = document.getElementById('medicines-container');
    const template = document.getElementById('medicine-template').innerHTML;
    const newRow = template.replace(/INDEX/g, medicineIndex);
    container.insertAdjacentHTML('beforeend', newRow);
    medicineIndex++;
}

// Validate the form before submitting
function validatePrescriptionForm() {
    const patientId = document.getElementById('patient_id').value;
    if (!patientId) {
        alert('Please select a patient');
        return false;
    }
    
    const medicineRows = document.querySelectorAll('.medicine-item');
    if (medicineRows.length === 0) {
        alert('Please add at least one medicine');
        return false;
    }
    
    for (let row of medicineRows) {
        const select = row.querySelector('.medicine-select');
        if (!select.value) {
            alert('Please select a medicine for every row');
            return false;
        }
    }
    
    return true;
}