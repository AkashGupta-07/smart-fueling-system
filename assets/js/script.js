// assets/js/script.js

// ====== COMMON UTILITY FUNCTIONS ======
function showLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.style.display = 'flex';
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.style.display = 'none';
}

function showAlert(message, type = 'success') {
    // Create alert element
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `
        ${type === 'success' ? '✅' : '⚠️'} 
        ${message}
        <span style="float:right;cursor:pointer;" onclick="this.parentElement.remove()">×</span>
    `;
    
    // Add to top of body
    document.body.insertBefore(alertDiv, document.body.firstChild);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentElement) {
            alertDiv.remove();
        }
    }, 5000);
}

function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

// ====== FORM VALIDATION ======
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    return password.length >= 6;
}

function validateQuantity(quantity, max = 50) {
    return quantity > 0 && quantity <= max;
}

// ====== API CALLS ======
async function apiCall(url, method = 'GET', data = null) {
    showLoading();
    
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        },
    };
    
    if (data && (method === 'POST' || method === 'PUT')) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        const result = await response.json();
        hideLoading();
        return result;
    } catch (error) {
        hideLoading();
        console.error('API Error:', error);
        showAlert('Network error. Please try again.', 'error');
        return { success: false, message: 'Network error' };
    }
}

// ====== SESSION MANAGEMENT ======
function setSessionData(key, value) {
    sessionStorage.setItem(key, JSON.stringify(value));
}

function getSessionData(key) {
    const data = sessionStorage.getItem(key);
    return data ? JSON.parse(data) : null;
}

function clearSessionData() {
    sessionStorage.clear();
}

// ====== PAYMENT FUNCTIONS ======
function initializeRazorpay(options) {
    return new Promise((resolve) => {
        const script = document.createElement('script');
        script.src = 'https://checkout.razorpay.com/v1/checkout.js';
        script.onload = () => {
            const rzp = new Razorpay(options);
            resolve(rzp);
        };
        document.body.appendChild(script);
    });
}

async function processPayment(amount, description, orderId) {
    try {
        const response = await apiCall('create_payment.php', 'POST', {
            amount: amount,
            description: description,
            order_id: orderId
        });
        
        if (response.success) {
            const options = {
                key: response.key_id,
                amount: response.amount,
                currency: 'INR',
                name: 'Smart Fueling System',
                description: description,
                order_id: response.order_id,
                handler: function(response) {
                    // Payment success handler
                    verifyPayment(response);
                },
                prefill: {
                    name: response.user_name,
                    email: response.user_email,
                    contact: response.user_phone || ''
                },
                theme: {
                    color: '#3498db'
                }
            };
            
            const rzp = await initializeRazorpay(options);
            rzp.open();
        } else {
            showAlert(response.message || 'Payment initialization failed', 'error');
        }
    } catch (error) {
        console.error('Payment error:', error);
        showAlert('Payment processing failed', 'error');
    }
}

async function verifyPayment(paymentResponse) {
    try {
        const result = await apiCall('verify_payment.php', 'POST', paymentResponse);
        
        if (result.success) {
            showAlert('Payment successful! Redirecting...', 'success');
            setTimeout(() => {
                window.location.href = 'payment_success.php';
            }, 2000);
        } else {
            showAlert('Payment verification failed: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Verification error:', error);
        showAlert('Payment verification failed', 'error');
    }
}

// ====== PUMP MANAGEMENT ======
function selectPump(pumpId, pumpNumber, fuelType, price) {
    setSessionData('selectedPump', {
        id: pumpId,
        number: pumpNumber,
        fuelType: fuelType,
        price: price
    });
    
    // Update UI
    document.querySelectorAll('.pump-card').forEach(card => {
        card.classList.remove('selected');
    });
    
    const selectedCard = document.querySelector(`[data-pump-id="${pumpId}"]`);
    if (selectedCard) {
        selectedCard.classList.add('selected');
    }
    
    // Show fuel selection section
    const fuelSection = document.getElementById('fuelSelection');
    if (fuelSection) {
        fuelSection.style.display = 'block';
        document.getElementById('selectedPumpInfo').textContent = 
            `Pump ${pumpNumber} - ${fuelType}`;
    }
}

// ====== FUEL CALCULATION ======
function calculateFuelTotal(quantity, pricePerLiter) {
    const total = quantity * pricePerLiter;
    return {
        quantity: quantity,
        price: pricePerLiter,
        total: parseFloat(total.toFixed(2)),
        formattedTotal: formatCurrency(total)
    };
}

// ====== COUNTDOWN TIMER ======
function startCountdown(seconds, elementId, redirectUrl) {
    let countdown = seconds;
    const element = document.getElementById(elementId);
    
    if (!element) return;
    
    const interval = setInterval(() => {
        element.textContent = countdown;
        countdown--;
        
        if (countdown < 0) {
            clearInterval(interval);
            if (redirectUrl) {
                window.location.href = redirectUrl;
            }
        }
    }, 1000);
    
    return interval;
}

// ====== PAGE SPECIFIC FUNCTIONS ======
// Dashboard functions
function initializeDashboard() {
    console.log('Dashboard initialized');
    
    // Add event listeners for pump selection
    document.querySelectorAll('.select-pump-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const pumpId = this.dataset.pumpId;
            const pumpNumber = this.dataset.pumpNumber;
            const fuelType = this.dataset.fuelType;
            const price = this.dataset.price;
            
            selectPump(pumpId, pumpNumber, fuelType, price);
        });
    });
    
    // Quantity input validation
    const quantityInput = document.getElementById('fuelQuantity');
    if (quantityInput) {
        quantityInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            if (value > 50) {
                this.value = 50;
                showAlert('Maximum 50 liters per transaction', 'warning');
            }
        });
    }
}

// Payment page functions
function initializePaymentPage() {
    console.log('Payment page initialized');
    
    // Payment method selection
    document.querySelectorAll('.payment-method').forEach(method => {
        method.addEventListener('click', function() {
            document.querySelectorAll('.payment-method').forEach(m => {
                m.classList.remove('selected');
            });
            this.classList.add('selected');
            
            const methodValue = this.dataset.method;
            document.getElementById('selectedMethod').value = methodValue;
        });
    });
    
    // Safety checkboxes
    const checkboxes = document.querySelectorAll('.safety-checkbox');
    const payButton = document.getElementById('payButton');
    
    function updatePayButton() {
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        const methodSelected = document.querySelector('.payment-method.selected');
        
        if (payButton) {
            payButton.disabled = !(allChecked && methodSelected);
        }
    }
    
    checkboxes.forEach(cb => {
        cb.addEventListener('change', updatePayButton);
    });
}

// Fueling page functions
function simulateFueling(totalLiters, flowRate = 0.5) {
    let currentLiters = 0;
    const intervalTime = 1000; // Update every second
    const litersPerUpdate = flowRate;
    
    return new Promise((resolve) => {
        const interval = setInterval(() => {
            currentLiters += litersPerUpdate;
            
            if (currentLiters >= totalLiters) {
                currentLiters = totalLiters;
                clearInterval(interval);
                resolve(currentLiters);
            }
            
            // Update UI
            const progressPercent = (currentLiters / totalLiters) * 100;
            const progressBar = document.getElementById('fuelProgress');
            const litersDisplay = document.getElementById('currentLiters');
            const amountDisplay = document.getElementById('currentAmount');
            
            if (progressBar) progressBar.style.width = progressPercent + '%';
            if (litersDisplay) litersDisplay.textContent = currentLiters.toFixed(2);
            
            // You would need to know the price per liter to calculate amount
            // if (amountDisplay) amountDisplay.textContent = formatCurrency(currentLiters * pricePerLiter);
            
        }, intervalTime);
    });
}

// ====== INITIALIZE ON PAGE LOAD ======
document.addEventListener('DOMContentLoaded', function() {
    console.log('Smart Fueling System loaded');
    
    // Add loading overlay to all pages
    if (!document.getElementById('loadingOverlay')) {
        const loadingOverlay = document.createElement('div');
        loadingOverlay.id = 'loadingOverlay';
        loadingOverlay.className = 'loading-overlay';
        loadingOverlay.innerHTML = '<div class="loading-spinner"></div>';
        document.body.appendChild(loadingOverlay);
    }
    
    // Initialize page-specific functions based on current page
    const path = window.location.pathname;
    
    if (path.includes('dashboard.php')) {
        initializeDashboard();
    } else if (path.includes('payment.php')) {
        initializePaymentPage();
    } else if (path.includes('fueling.php')) {
        // Auto-start fueling simulation
        setTimeout(() => {
            const totalLiters = document.getElementById('totalLiters')?.value || 10;
            simulateFueling(parseFloat(totalLiters));
        }, 1000);
    }
    
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            if (alert.parentElement) {
                alert.remove();
            }
        });
    }, 5000);
});

// ====== ERROR HANDLING ======
window.onerror = function(message, source, lineno, colno, error) {
    console.error('Global error:', { message, source, lineno, colno, error });
    showAlert('An error occurred. Please refresh the page.', 'error');
    return true;
};

// ====== EXPORT FUNCTIONS FOR GLOBAL USE ======
window.SFS = {
    showLoading,
    hideLoading,
    showAlert,
    formatCurrency,
    processPayment,
    startCountdown,
    selectPump,
    calculateFuelTotal
};