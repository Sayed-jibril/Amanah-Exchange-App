// Form Validation Utilities

class FormValidator {
  constructor(formId, options = {}) {
    this.form = document.getElementById(formId);
    if (!this.form) return;

    this.options = {
      validateOnBlur: true,
      validateOnSubmit: true,
      showErrors: true,
      errorClass: "error",
      errorElement: "div",
      ...options,
    };

    this.errors = new Map();
    this.init();
  }

  init() {
    if (this.options.validateOnBlur) {
      const inputs = this.form.querySelectorAll("input, select, textarea");
      inputs.forEach((input) => {
        input.addEventListener("blur", () => this.validateField(input));
        input.addEventListener("input", () => this.clearFieldError(input));
      });
    }

    if (this.options.validateOnSubmit) {
      this.form.addEventListener("submit", (e) => {
        if (!this.validateForm()) {
          e.preventDefault();
          this.showFormErrors();
        }
      });
    }
  }

  validateField(field) {
    const value = field.value.trim();
    const rules = field.dataset.validation
      ? JSON.parse(field.dataset.validation)
      : {};
    const fieldErrors = [];

    // Required
    if (field.required && !value) {
      fieldErrors.push("This field is required");
    }

    // Min length
    if (rules.minLength && value.length < rules.minLength) {
      fieldErrors.push(`Minimum ${rules.minLength} characters required`);
    }

    // Max length
    if (rules.maxLength && value.length > rules.maxLength) {
      fieldErrors.push(`Maximum ${rules.maxLength} characters allowed`);
    }

    // Email
    if (field.type === "email" && value) {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(value)) {
        fieldErrors.push("Please enter a valid email address");
      }
    }

    // Phone
    if (field.type === "tel" && value) {
      const phoneRegex =
        /^[\+]?[(]?[0-9]{3}[)]?[-\s\.]?[0-9]{3}[-\s\.]?[0-9]{4,6}$/;
      if (!phoneRegex.test(value)) {
        fieldErrors.push("Please enter a valid phone number");
      }
    }

    // Number
    if (field.type === "number" && value) {
      if (isNaN(value)) {
        fieldErrors.push("Please enter a valid number");
      } else {
        const num = parseFloat(value);
        if (rules.min !== undefined && num < rules.min) {
          fieldErrors.push(`Minimum value is ${rules.min}`);
        }
        if (rules.max !== undefined && num > rules.max) {
          fieldErrors.push(`Maximum value is ${rules.max}`);
        }
      }
    }

    // Pattern
    if (rules.pattern && value) {
      const regex = new RegExp(rules.pattern);
      if (!regex.test(value)) {
        fieldErrors.push(rules.patternMessage || "Invalid format");
      }
    }

    // Confirm password
    if (rules.match) {
      const matchField = document.getElementById(rules.match);
      if (matchField && value !== matchField.value) {
        fieldErrors.push("Passwords do not match");
      }
    }

    if (fieldErrors.length > 0) {
      this.setFieldError(field, fieldErrors);
      return false;
    } else {
      this.clearFieldError(field);
      return true;
    }
  }

  validateForm() {
    const fields = this.form.querySelectorAll("input, select, textarea");
    let isValid = true;

    fields.forEach((field) => {
      if (!this.validateField(field)) {
        isValid = false;
      }
    });

    return isValid;
  }

  setFieldError(field, errors) {
    this.errors.set(field, errors);

    if (this.options.showErrors) {
      this.displayFieldError(field, errors);
    }

    field.classList.add(this.options.errorClass);
  }

  clearFieldError(field) {
    this.errors.delete(field);

    const errorElement = field.nextElementSibling;
    if (errorElement && errorElement.classList.contains("error-message")) {
      errorElement.remove();
    }

    field.classList.remove(this.options.errorClass);
  }

  displayFieldError(field, errors) {
    // Remove existing error
    const existingError = field.nextElementSibling;
    if (existingError && existingError.classList.contains("error-message")) {
      existingError.remove();
    }

    // Create error element
    const errorElement = document.createElement(this.options.errorElement);
    errorElement.className = "error-message";
    errorElement.style.color = "var(--danger)";
    errorElement.style.fontSize = "12px";
    errorElement.style.marginTop = "4px";
    errorElement.innerHTML = errors.join("<br>");

    field.parentNode.insertBefore(errorElement, field.nextSibling);
  }

  showFormErrors() {
    const firstError = this.form.querySelector(`.${this.options.errorClass}`);
    if (firstError) {
      firstError.focus();
    }

    // Scroll to first error
    firstError?.scrollIntoView({
      behavior: "smooth",
      block: "center",
    });
  }

  reset() {
    this.errors.clear();
    const errorElements = this.form.querySelectorAll(".error-message");
    errorElements.forEach((el) => el.remove());

    const errorFields = this.form.querySelectorAll(
      `.${this.options.errorClass}`,
    );
    errorFields.forEach((field) =>
      field.classList.remove(this.options.errorClass),
    );
  }
}

// Credit card validation
function validateCardNumber(number) {
  const regex = /^[0-9]{16}$/;
  if (!regex.test(number.replace(/\s/g, ""))) return false;

  // Luhn algorithm
  let sum = 0;
  let isEven = false;

  for (let i = number.length - 1; i >= 0; i--) {
    let digit = parseInt(number.charAt(i), 10);

    if (isEven) {
      digit *= 2;
      if (digit > 9) {
        digit -= 9;
      }
    }

    sum += digit;
    isEven = !isEven;
  }

  return sum % 10 === 0;
}

// IBAN validation
function validateIBAN(iban) {
  iban = iban.replace(/\s/g, "").toUpperCase();

  // Basic format check
  const regex = /^[A-Z]{2}[0-9]{2}[A-Z0-9]{1,30}$/;
  if (!regex.test(iban)) return false;

  // Move first 4 chars to end
  const rearranged = iban.substring(4) + iban.substring(0, 4);

  // Convert letters to numbers
  const converted = rearranged
    .split("")
    .map((char) => {
      if (isNaN(parseInt(char, 10))) {
        return (char.charCodeAt(0) - 55).toString();
      }
      return char;
    })
    .join("");

  // Mod 97
  let remainder = 0;
  for (let i = 0; i < converted.length; i++) {
    remainder = (remainder * 10 + parseInt(converted[i], 10)) % 97;
  }

  return remainder === 1;
}

// Password strength checker
function checkPasswordStrength(password) {
  let score = 0;
  let feedback = [];

  if (password.length >= 8) score++;
  else feedback.push("Use at least 8 characters");

  if (/[a-z]/.test(password)) score++;
  else feedback.push("Add lowercase letters");

  if (/[A-Z]/.test(password)) score++;
  else feedback.push("Add uppercase letters");

  if (/[0-9]/.test(password)) score++;
  else feedback.push("Add numbers");

  if (/[^a-zA-Z0-9]/.test(password)) score++;
  else feedback.push("Add special characters");

  return {
    score: score,
    strength: ["Very Weak", "Weak", "Fair", "Good", "Strong"][score],
    feedback: feedback,
  };
}

// Date validation
function isValidDate(dateString) {
  const date = new Date(dateString);
  return date instanceof Date && !isNaN(date);
}

// Future date validation
function isFutureDate(dateString) {
  const date = new Date(dateString);
  const today = new Date();
  return date > today;
}

// File validation
function validateFile(file, options = {}) {
  const errors = [];

  // Check file size (in MB)
  if (options.maxSize && file.size > options.maxSize * 1024 * 1024) {
    errors.push(`File size exceeds ${options.maxSize}MB`);
  }

  // Check file type
  if (options.allowedTypes && !options.allowedTypes.includes(file.type)) {
    errors.push("File type not allowed");
  }

  // Check file extension
  if (options.allowedExtensions) {
    const extension = "." + file.name.split(".").pop().toLowerCase();
    if (!options.allowedExtensions.includes(extension)) {
      errors.push("File extension not allowed");
    }
  }

  return {
    valid: errors.length === 0,
    errors: errors,
  };
}

// Export functions
window.FormValidator = FormValidator;
window.validateCardNumber = validateCardNumber;
window.validateIBAN = validateIBAN;
window.checkPasswordStrength = checkPasswordStrength;
window.validateFile = validateFile;
