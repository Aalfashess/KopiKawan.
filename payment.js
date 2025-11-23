document.addEventListener('DOMContentLoaded', function () {
    feather.replace();

    const paymentOptions = document.querySelectorAll('.payment-option');
    const paymentDetails = document.querySelectorAll('.payment-details');
    const payButton = document.getElementById('payButton');
    const successNotification = document.getElementById('successNotification');
    const homeButton = document.getElementById('homeButton');

    paymentOptions.forEach(option => {
        option.addEventListener('click', function () {
            paymentOptions.forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');

            paymentDetails.forEach(detail => detail.classList.remove('active'));

            const method = this.getAttribute('data-method');
            const detailsElement = document.getElementById(method + 'Details');
            if (detailsElement) {
                detailsElement.classList.add('active');
            }
        });
    });

    const cardNumberInput = document.getElementById('cardNumber');
    if (cardNumberInput) {
        cardNumberInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ');
            e.target.value = formattedValue || value;
        });
    }

    const expiryDateInput = document.getElementById('expiryDate');
    if (expiryDateInput) {
        expiryDateInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });
    }

    const cvvInput = document.getElementById('cvv');
    if (cvvInput) {
        cvvInput.addEventListener('input', function (e) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
        });
    }

    const phoneNumberInput = document.getElementById('phoneNumber');
    if (phoneNumberInput) {
        phoneNumberInput.addEventListener('input', function (e) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
        });
    }

    // 🆕 VALIDASI INPUT UNTUK NOMOR TELEPON DELIVERY
    const deliveryPhoneInput = document.getElementById('deliveryPhone');
    if (deliveryPhoneInput) {
        deliveryPhoneInput.addEventListener('input', function (e) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
        });
    }

    payButton.addEventListener('click', function () {
        let isValid = true;
        const selectedMethod = document.querySelector('.payment-option.selected');
        let paymentMethodName = 'unknown';

        if (!selectedMethod) {
            alert('Pilih metode pembayaran terlebih dahulu');
            isValid = false;
        } else {
            const method = selectedMethod.getAttribute('data-method');

            if (method === 'credit') {
                paymentMethodName = 'Kartu Kredit/Debit';
                const cardNumber = document.getElementById('cardNumber').value.replace(/\s/g, '');
                const cardName = document.getElementById('cardName').value;
                const expiryDate = document.getElementById('expiryDate').value;
                const cvv = document.getElementById('cvv').value;

                if (!cardNumber || cardNumber.length < 16 || !cardName || !expiryDate || !cvv) {
                    alert('Harap lengkapi semua informasi kartu kredit dengan benar');
                    isValid = false;
                }
            } else if (method === 'ewallet') {
                const ewalletSelect = document.getElementById('ewalletSelect').value;
                const phoneNumber = document.getElementById('phoneNumber').value;

                if (!ewalletSelect || !phoneNumber || phoneNumber.length < 10) {
                    alert('Harap pilih e-wallet dan masukkan nomor telepon yang valid');
                    isValid = false;
                } else {
                    paymentMethodName = 'E-Wallet - ' + ewalletSelect.toUpperCase();
                }
            } else if (method === 'bank') {
                const bankSelect = document.getElementById('bankSelect').value;

                if (!bankSelect) {
                    alert('Harap pilih bank');
                    isValid = false;
                } else {
                    paymentMethodName = 'Transfer Bank - ' + bankSelect.toUpperCase();
                }
            }
            
            // 🆕 VALIDASI UNTUK DELIVERY
            const selectedOrderType = document.querySelector('.order-type-btn.selected');
            if (selectedOrderType) {
                const orderType = selectedOrderType.getAttribute('data-type');
                if (orderType === 'delivery') {
                    const deliveryName = document.getElementById('deliveryName').value;
                    const deliveryPhone = document.getElementById('deliveryPhone').value;
                    const deliveryAddress = document.getElementById('deliveryAddressText').value;

                    if (!deliveryName || !deliveryPhone || !deliveryAddress) {
                        alert('Harap lengkapi alamat pengiriman untuk pesanan delivery');
                        isValid = false;
                    } else if (deliveryPhone.length < 10) {
                        alert('Nomor telepon harus minimal 10 digit');
                        isValid = false;
                    }
                }
            }
        }

        if (isValid) {
            payButton.disabled = true;
            payButton.textContent = 'Memproses...';

            setTimeout(() => {
                fetch('payment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=clear_cart&payment_method=' + encodeURIComponent(paymentMethodName)
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            successNotification.classList.add('active');
                            console.log('Order berhasil disimpan dengan ID:', data.order_id);
                        } else {
                            alert('Gagal memproses pembayaran: ' + (data.error || 'Unknown error'));
                            payButton.disabled = false;
                            payButton.textContent = 'Bayar Sekarang';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        payButton.disabled = false;
                        payButton.textContent = 'Bayar Sekarang';
                        alert('Terjadi kesalahan saat memproses pembayaran');
                    });
            }, 2000);
        }
    });

    homeButton.addEventListener('click', function () {
        window.location.href = 'home.php';
    });
});

async function updateQuantity(name, change) {
    const itemElement = document.querySelector(`.order-item[data-item="${name}"]`);
    if (!itemElement) return;

    const quantityElement = itemElement.querySelector('.quantity-value');
    let currentQty = parseInt(quantityElement.textContent);
    let newQty = currentQty + change;

    if (newQty < 1) return;

    try {
        const response = await fetch('payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=update_qty&name=${encodeURIComponent(name)}&qty=${newQty}`
        });

        const data = await response.json();

        if (data.success) {
            quantityElement.textContent = newQty;
            updateTotals(data);
        }
    } catch (error) {
        console.error('Error updating quantity:', error);
    }
}

async function removeItem(name) {
    if (!confirm('Apakah Anda yakin ingin menghapus item ini?')) {
        return;
    }

    try {
        const response = await fetch('payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remove_item&name=${encodeURIComponent(name)}`
        });

        const data = await response.json();

        if (data.success) {
            const itemElement = document.querySelector(`.order-item[data-item="${name}"]`);
            if (itemElement) {
                itemElement.remove();
            }

            updateTotals(data);

            if (data.total_items === 0) {
                location.reload();
            }
        }
    } catch (error) {
        console.error('Error removing item:', error);
    }
}

async function updateOrderType(orderType) {
    try {
        const response = await fetch('payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=update_order_type&order_type=${orderType}`
        });

        const data = await response.json();

        if (data.success) {
            document.querySelectorAll('.order-type-btn').forEach(btn => {
                if (btn.getAttribute('data-type') === orderType) {
                    btn.classList.add('selected');
                } else {
                    btn.classList.remove('selected');
                }
            });

            // 🆕 Tampilkan/sembunyikan form alamat untuk delivery
            const deliveryAddress = document.getElementById('deliveryAddress');
            if (orderType === 'delivery') {
                deliveryAddress.style.display = 'block';
            } else {
                deliveryAddress.style.display = 'none';
            }

            updateTotals(data);
        }
    } catch (error) {
        console.error('Error updating order type:', error);
    }
}

function updateTotals(data) {
    document.getElementById('subtotal').textContent = 'Rp ' + data.subtotal.toLocaleString();
    document.getElementById('tax').textContent = 'Rp ' + data.tax.toLocaleString();
    document.getElementById('grand-total').textContent = 'Rp ' + data.grand_total.toLocaleString();

    const taxRow = document.getElementById('tax-row');
    const deliveryRow = document.getElementById('delivery-row');
    const deliveryFee = document.getElementById('delivery-fee');
    
    // 🆕 Tampilkan/sembunyikan baris pajak dan delivery
    if (data.tax > 0) {
        taxRow.style.display = 'flex';
    } else {
        taxRow.style.display = 'none';
    }
    
    if (data.delivery_fee > 0) {
        deliveryRow.style.display = 'flex';
        deliveryFee.textContent = 'Rp ' + data.delivery_fee.toLocaleString();
    } else {
        deliveryRow.style.display = 'none';
    }
}

// Contoh validasi dasar
function validatePayment() {
    const selectedMethod = document.querySelector('.payment-option.active').dataset.method;
    
    if (selectedMethod === 'credit') {
        const cardNumber = document.getElementById('cardNumber').value;
        const cardName = document.getElementById('cardName').value;
        const expiryDate = document.getElementById('expiryDate').value;
        const cvv = document.getElementById('cvv').value;
        
        if (!cardNumber || !cardName || !expiryDate || !cvv) {
            alert('Harap lengkapi semua data kartu kredit!');
            return false;
        }
        
        // Validasi format tanggal (MM/YY)
        if (!/^\d{2}\/\d{2}$/.test(expiryDate)) {
            alert('Format tanggal kadaluarsa tidak valid! Gunakan format MM/YY');
            return false;
        }
    }
    
    return true;
}