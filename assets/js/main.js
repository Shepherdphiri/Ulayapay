// UlayaPay Main JavaScript

// Format currency
function formatCurrency(amount, currency = 'MWK') {
    const symbols = {
        'MWK': 'MK',
        'USD': '$',
        'ZAR': 'R',
        'KES': 'KSh',
        'TZS': 'TSh'
    };
    
    const symbol = symbols[currency] || currency;
    const formattedAmount = amount.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    
    if (currency === 'USD') {
        return symbol + ' ' + formattedAmount;
    } else {
        return symbol + ' ' + formattedAmount;
    }
}

// Show notification
function showNotification(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3`;
    alertDiv.style.zIndex = '9999';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Confirm action
function confirmAction(message) {
    return confirm(message);
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return date.toLocaleDateString('en-US', options);
}

// Validate amount
function validateAmount(input) {
    const value = parseFloat(input.value);
    const max = parseFloat(input.max) || Infinity;
    const min = parseFloat(input.min) || 0;
    
    if (isNaN(value) || value < min || value > max) {
        input.classList.add('is-invalid');
        return false;
    } else {
        input.classList.remove('is-invalid');
        return true;
    }
}

// Handle form submission with loading state
function handleFormSubmit(form, submitButton) {
    form.addEventListener('submit', function() {
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
    });
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    // Enable Bootstrap tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Enable Bootstrap popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Add loading state to forms
    document.querySelectorAll('form').forEach(form => {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            handleFormSubmit(form, submitBtn);
        }
    });
    
    // Add amount validation
    document.querySelectorAll('input[type="number"][min]').forEach(input => {
        input.addEventListener('input', function() {
            validateAmount(this);
        });
    });
});

// Mobile money provider selector
const mobileMoneyProviders = {
    'Airtel Money': {
        regex: /^(099|098|097|088)/,
        length: 10
    },
    'TNM Mpamba': {
        regex: /^(0991|0888|0999)/,
        length: 10
    },
    'M-Pesa': {
        regex: /^(0|254)/,
        length: 10
    }
};

// Validate phone number based on provider
function validatePhoneNumber(phone, provider) {
    const providerConfig = mobileMoneyProviders[provider];
    if (!providerConfig) return false;
    
    // Remove any non-digit characters
    const cleanPhone = phone.replace(/\D/g, '');
    
    return providerConfig.regex.test(cleanPhone) && cleanPhone.length === providerConfig.length;
}

// Exchange rate calculator
class ExchangeCalculator {
    constructor(rateElement, fromElement, toElement, amountElement) {
        this.rateElement = rateElement;
        this.fromElement = fromElement;
        this.toElement = toElement;
        this.amountElement = amountElement;
        
        this.init();
    }
    
    init() {
        this.fromElement.addEventListener('change', () => this.calculate());
        this.toElement.addEventListener('change', () => this.calculate());
        this.amountElement.addEventListener('input', () => this.calculate());
    }
    
    async calculate() {
        const from = this.fromElement.value;
        const to = this.toElement.value;
        const amount = parseFloat(this.amountElement.value);
        
        if (from && to && amount > 0) {
            try {
                // In production, you'd fetch from your API
                const rate = await this.getExchangeRate(from, to);
                const converted = amount * rate;
                
                this.rateElement.textContent = `1 ${from} = ${rate.toFixed(4)} ${to}`;
                this.convertedAmount.textContent = `${converted.toFixed(2)} ${to}`;
            } catch (error) {
                console.error('Failed to get exchange rate:', error);
            }
        }
    }
    
    async getExchangeRate(from, to) {
        // Simulate API call
        return new Promise((resolve) => {
            setTimeout(() => {
                const rates = {
                    'MWK_USD': 0.00098,
                    'USD_MWK': 1020.50,
                    'MWK_ZAR': 0.018,
                    'ZAR_MWK': 55.50
                };
                resolve(rates[`${from}_${to}`] || 1);
            }, 500);
        });
    }
}