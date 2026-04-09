$(document).ready(function() {
    // Initialize tooltips (AdminLTE style)
    $('[data-toggle="tooltip"]').tooltip();

    // Load data for tables if on respective pages
    if ($('#carsTable').length) loadCars();
    if ($('#customersTable').length) loadCustomers();
    if ($('#rentalsTable').length) loadRentals();
});

function loadCars() {
    // fetch tbody from manage_cars.php
    $.ajax({
        url: 'manage_cars.php',
        type: 'GET',
        success: function(html) {
            // html already contains <tbody>...</tbody>
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const tbody = doc.querySelector('tbody');
            if (tbody) {
                $('#carsTable').html(tbody.innerHTML);
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading cars:', error);
            showAlert('danger', 'Failed to load cars');
        }
    });
}

function loadCustomers() {
    $.ajax({
        url: 'manage_customers.php',
        type: 'GET',
        success: function(html) {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const tableBody = doc.querySelector('tbody');
            $('#customersTable').html(tableBody.innerHTML);
        },
        error: function(xhr, status, error) {
            console.error('Error loading customers:', error);
            showAlert('danger', 'Failed to load customers');
        }
    });
}

function loadRentals() {
    $.ajax({
        url: 'manage_rentals.php',
        type: 'GET',
        success: function(html) {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const tableBody = doc.querySelector('tbody');
            $('#rentalsTable').html(tableBody.innerHTML);
        },
        error: function(xhr, status, error) {
            console.error('Error loading rentals:', error);
            showAlert('danger', 'Failed to load rentals');
        }
    });
}

function editCar(id, brand, model, year, price, numberPlate, photo) {
    $('#carId').val(id);
    $('#carBrand').val(brand);
    $('#carModel').val(model);
    $('#carYear').val(year);
    $('#carPrice').val(price);
    $('#carNumberPlate').val(numberPlate);
    $('#carAction').val('edit');
    $('#carModalLabel').text('Edit Car');
    if (photo) {
        $('#currentPhotoImg').attr('src', photo);
        $('#currentPhotoPath').val(photo);
        $('#currentPhoto').show();
    } else {
        $('#currentPhoto').hide();
        $('#currentPhotoPath').val('');
    }
    $('#carModal').modal('show');
}

function addCar() {
    $('#carForm').trigger('reset');
    $('#carId').val('');
    $('#carAction').val('add');
    $('#carModalLabel').text('Add Car');
    $('#currentPhoto').hide();
    $('#currentPhotoPath').val('');
    $('#carModal').modal('show');
}

function saveCar() {
    const form = document.getElementById('carForm');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    const formData = new FormData(form);
    $.ajax({
        url: 'manage_cars.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(result) {
            if (result.success) {
                $('#carModal').modal('hide');
                loadCars();
                showAlert('success', 'Car saved successfully');
            } else {
                showAlert('danger', result.error || 'Failed to save car');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText);
            showAlert('danger', 'Error saving car: ' + (xhr.responseJSON?.error || error));
        }
    });
}

function deleteCar(id) {
    if (confirm('Are you sure you want to delete this car?')) {
        $.ajax({
            url: 'manage_cars.php',
            type: 'POST',
            data: { id: id, action: 'delete' },
            dataType: 'json',
            success: function(result) {
                if (result.success) {
                    loadCars();
                    showAlert('success', 'Car deleted successfully');
                } else {
                    showAlert('danger', result.error || 'Failed to delete car');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                showAlert('danger', 'Error deleting car: ' + error);
            }
        });
    }
}

// ... other functions for customers/rentals unchanged ...

function showAlert(type, message) {
    const alertContainer = $('<div>', {
        class: `alert alert-${type} alert-dismissible fade show`,
        css: { position: 'fixed', top: '20px', right: '20px', zIndex: 1050 },
        html: `${message}<button type="button" class="close" data-dismiss="alert">&times;</button>`
    });
    $('body').append(alertContainer);
    setTimeout(() => {
        alertContainer.removeClass('show');
        setTimeout(() => alertContainer.remove(), 150);
    }, 3000);
}