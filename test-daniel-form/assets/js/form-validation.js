/**
 * MPG Contact Form Validation
 */
(function() {
    'use strict';

    // Wait for DOM to be ready
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('.mpg-contact-form-wrapper form');
        if (!form) return;

        // Auto-scroll to form if redirected with status
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('mpg_cf_status')) {
            console.log('Status found in URL, attempting to scroll to contact form');
            
            // Try multiple selectors to find the contact section
            const contactSection = document.querySelector('#contact') || 
                                 document.querySelector('#contact-title') || 
                                 document.querySelector('.mpg-contact-form-wrapper') ||
                                 document.querySelector('.contact');
            
            if (contactSection) {
                console.log('Contact section found, scrolling...', contactSection);
                setTimeout(function() {
                    // Try modern smooth scroll first
                    try {
                        contactSection.scrollIntoView({ 
                            behavior: 'smooth', 
                            block: 'start',
                            inline: 'nearest'
                        });
                    } catch (e) {
                        // Fallback for older browsers
                        console.log('Smooth scroll not supported, using fallback');
                        contactSection.scrollIntoView(true);
                        // Or use window.scrollTo if you know the position
                        const rect = contactSection.getBoundingClientRect();
                        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                        window.scrollTo({
                            top: scrollTop + rect.top - 50,
                            behavior: 'smooth'
                        });
                    }
                }, 300); // Increased delay to ensure page is fully loaded
            } else {
                console.log('Contact section not found for scrolling');
            }
        }

        // Check if validation is disabled
        if (form.dataset.noValidation === 'true') {
            return; // Skip validation setup
        }

        // Add validation on form submit
        form.addEventListener('submit', function(e) {
            console.log('Form submit event triggered');
            console.log('Form validation enabled');
            
            e.preventDefault();
            
            if (validateForm()) {
                console.log('Validation passed, submitting form');
                // If validation passes, submit the form
                submitForm();
            } else {
                console.log('Validation failed, form not submitted');
            }
        });

        // Add real-time validation on input change
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(function(input) {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                // Clear error state when user starts typing
                clearFieldError(this);
            });
        });
    });

    function validateForm() {
        const form = document.querySelector('.mpg-contact-form-wrapper form');
        let isValid = true;
        
        // Clear previous general errors
        clearGeneralError();

        // Validate each required field
        const requiredFields = [
            { name: 'mpg_cf[first_name]', label: 'First Name', type: 'text' },
            { name: 'mpg_cf[last_name]', label: 'Last Name', type: 'text' },
            { name: 'mpg_cf[email]', label: 'Email', type: 'email' },
            { name: 'mpg_cf[subject]', label: 'Subject', type: 'text' },
            { name: 'mpg_cf[message]', label: 'Message', type: 'text' }
        ];

        requiredFields.forEach(function(field) {
            const input = form.querySelector('[name="' + field.name + '"]');
            if (input && !validateField(input)) {
                isValid = false;
            }
        });

        if (!isValid) {
            showGeneralError('Please correct the highlighted fields below.');
            // Scroll to first error
            const firstError = form.querySelector('.form-group.error');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        return isValid;
    }

    function validateField(input) {
        const formGroup = input.closest('.form-group');
        const fieldName = input.name;
        const fieldValue = input.value.trim();
        let isValid = true;
        let errorMessage = '';

        // Clear previous error
        clearFieldError(input);

        // Check if field is required and empty
        if (isRequiredField(fieldName) && !fieldValue) {
            isValid = false;
            errorMessage = 'This field is required.';
        }
        // Validate email format
        else if (fieldName === 'mpg_cf[email]' && fieldValue && !isValidEmail(fieldValue)) {
            isValid = false;
            errorMessage = 'Please enter a valid email address.';
        }
        // Validate minimum length for text fields
        else if (fieldValue && (fieldName === 'mpg_cf[message]' && fieldValue.length < 10)) {
            isValid = false;
            errorMessage = 'Message must be at least 10 characters long.';
        }
        else if (fieldValue && (fieldName === 'mpg_cf[subject]' && fieldValue.length < 3)) {
            isValid = false;
            errorMessage = 'Subject must be at least 3 characters long.';
        }

        if (!isValid) {
            showFieldError(input, errorMessage);
        }

        return isValid;
    }

    function isRequiredField(fieldName) {
        const requiredFields = ['mpg_cf[first_name]', 'mpg_cf[last_name]', 'mpg_cf[email]', 'mpg_cf[subject]', 'mpg_cf[message]'];
        return requiredFields.includes(fieldName);
    }

    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function showFieldError(input, message) {
        const formGroup = input.closest('.form-group');
        if (!formGroup) return;

        formGroup.classList.add('error');
        
        let errorElement = formGroup.querySelector('.error-message');
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'error-message';
            input.insertAdjacentElement('afterend', errorElement);
        }
        
        errorElement.textContent = message;
        errorElement.style.display = 'block';
    }

    function clearFieldError(input) {
        const formGroup = input.closest('.form-group');
        if (!formGroup) return;

        formGroup.classList.remove('error');
        const errorElement = formGroup.querySelector('.error-message');
        if (errorElement) {
            errorElement.style.display = 'none';
        }
    }

    function showGeneralError(message) {
        const form = document.querySelector('.mpg-contact-form-wrapper form');
        let errorElement = form.querySelector('.general-error');
        
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'general-error';
            form.insertBefore(errorElement, form.firstChild);
        }
        
        errorElement.textContent = message;
        errorElement.style.display = 'block';
    }

    function clearGeneralError() {
        const errorElement = document.querySelector('.mpg-contact-form-wrapper .general-error');
        if (errorElement) {
            errorElement.style.display = 'none';
        }
    }

    function showSuccessMessage(message) {
        const form = document.querySelector('.mpg-contact-form-wrapper form');
        let successElement = form.querySelector('.success-message');
        
        if (!successElement) {
            successElement = document.createElement('div');
            successElement.className = 'success-message';
            form.insertBefore(successElement, form.firstChild);
        }
        
        successElement.textContent = message;
        successElement.style.display = 'block';
        
        // Hide after 5 seconds
        setTimeout(function() {
            successElement.style.display = 'none';
        }, 5000);
    }

    function submitForm() {
        console.log('submitForm() called');
        const form = document.querySelector('.mpg-contact-form-wrapper form');
        const formData = new FormData(form);
        const submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
        
        console.log('Submit button found:', submitButton);
        
        if (!submitButton) {
            console.log('No submit button found, submitting form normally');
            // If no submit button found, just submit the form normally
            form.submit();
            return;
        }
        
        // Disable submit button
        submitButton.disabled = true;
        const originalText = submitButton.textContent || submitButton.value;
        
        if (submitButton.tagName === 'BUTTON') {
            submitButton.innerHTML = 'SENDING...';
        } else {
            submitButton.value = 'Sending...';
        }
        
        console.log('Submitting form normally (no AJAX)');
        // Just submit the form normally instead of AJAX
        // WordPress will handle the redirect to success page
        form.submit();
    }

    function clearAllErrors() {
        const formGroups = document.querySelectorAll('.mpg-contact-form-wrapper .form-group');
        formGroups.forEach(function(group) {
            group.classList.remove('error');
            const errorElement = group.querySelector('.error-message');
            if (errorElement) {
                errorElement.style.display = 'none';
            }
        });
        clearGeneralError();
    }
})();
