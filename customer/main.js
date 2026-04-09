// Keep a reference to the modal instance
let bookingModalInstance;

function openBookingModal(carId) {
    document.getElementById('bookingCarId').value = carId;
    const modalElement = document.getElementById('bookingModal');
    if (!bookingModalInstance) bookingModalInstance = new bootstrap.Modal(modalElement);
    bookingModalInstance.show();
}

function bookCar() {
    const form = document.getElementById('bookingForm');
    if (!form.checkValidity()) { form.reportValidity(); return; }

    const formData = new FormData(form);

    fetch('book_car.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            alert(res.message || "Booking processed!");
            if(res.success) bookingModalInstance.hide();
        })
        .catch(err => {
            console.error(err);
            alert('Something went wrong!');
        });
}
