document.addEventListener('DOMContentLoaded', function () {
  const toggle = document.querySelector('.nav-toggle');
  const navigation = document.querySelector('#site-navigation');

  if (toggle && navigation) {
    function closeNavigation() {
      toggle.setAttribute('aria-expanded', 'false');
      navigation.classList.remove('is-open');
    }

    toggle.addEventListener('click', function () {
      const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!isExpanded));
      navigation.classList.toggle('is-open', !isExpanded);
    });

    navigation.addEventListener('click', function (event) {
      if (event.target.closest('a')) {
        closeNavigation();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        closeNavigation();
      }
    });
  }

  if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver(function (entries, observer) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });

    document.querySelectorAll('.reveal').forEach(function (element) {
      element.classList.add('reveal--pending');
      revealObserver.observe(element);
    });
  }

  const foodGrid = document.querySelector('#food-grid');
  if (foodGrid) {
    const foodItems = Array.from(foodGrid.querySelectorAll('[data-food-item]'));
    const searchInput = document.querySelector('#food-search');
    const categoryFilter = document.querySelector('#category-filter');
    const expirySort = document.querySelector('#expiry-sort');
    const noResults = document.querySelector('#no-food-results');

    function updateFoodList() {
      const searchTerm = searchInput.value.trim().toLocaleLowerCase();
      const selectedCategory = categoryFilter.value;
      const sortDirection = expirySort.value === 'latest' ? -1 : 1;

      foodItems.sort(function (first, second) {
        const expiryOrder = first.dataset.expiry.localeCompare(second.dataset.expiry) * sortDirection;
        return expiryOrder || first.querySelector('h2').textContent.localeCompare(second.querySelector('h2').textContent);
      });

      foodItems.forEach(function (item) {
        foodGrid.appendChild(item);
        const matchesSearch = item.dataset.name.toLocaleLowerCase().includes(searchTerm);
        const matchesCategory = selectedCategory === '' || item.dataset.category === selectedCategory;
        item.hidden = !matchesSearch || !matchesCategory;
      });

      noResults.hidden = foodItems.some(function (item) {
        return !item.hidden;
      });
    }

    searchInput.addEventListener('input', updateFoodList);
    categoryFilter.addEventListener('change', updateFoodList);
    expirySort.addEventListener('change', updateFoodList);
  }

  const deleteDialog = document.querySelector('#delete-dialog');
  const deleteForm = deleteDialog && deleteDialog.querySelector('form');
  const deleteItemId = document.querySelector('#delete-item-id');
  const deleteItemName = document.querySelector('#delete-item-name');
  const deleteButtons = document.querySelectorAll('.js-delete-item');

  if (deleteDialog && deleteForm && deleteItemId && deleteItemName) {
    deleteButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        deleteItemId.value = button.dataset.itemId;
        deleteItemName.textContent = button.dataset.itemName;

        if (typeof deleteDialog.showModal === 'function') {
          deleteDialog.showModal();
        } else if (window.confirm('Remove ' + button.dataset.itemName + ' from your food list?')) {
          deleteForm.submit();
        }
      });
    });

    const cancelDelete = document.querySelector('#cancel-delete');
    if (cancelDelete) {
      cancelDelete.addEventListener('click', function () {
        deleteDialog.close();
      });
    }

    deleteDialog.addEventListener('click', function (event) {
      if (event.target === deleteDialog) {
        deleteDialog.close();
      }
    });
  }

  function addDescriptionId(field, id) {
    const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    if (!ids.includes(id)) {
      ids.push(id);
      field.setAttribute('aria-describedby', ids.join(' '));
    }
  }

  function removeDescriptionId(field, id) {
    const ids = (field.getAttribute('aria-describedby') || '')
      .split(/\s+/)
      .filter(function (existingId) {
        return existingId && existingId !== id;
      });

    if (ids.length) {
      field.setAttribute('aria-describedby', ids.join(' '));
    } else {
      field.removeAttribute('aria-describedby');
    }
  }

  function setFieldError(field, message) {
    const errorId = field.id ? field.id + '-client-error' : field.name + '-client-error';
    const errorElement = document.getElementById(errorId);

    field.classList.add('input--invalid');
    field.setAttribute('aria-invalid', 'true');
    addDescriptionId(field, errorId);

    if (errorElement) {
      errorElement.textContent = message;
      return;
    }

    const inlineError = document.createElement('small');
    inlineError.className = 'field-error';
    inlineError.id = errorId;
    inlineError.setAttribute('role', 'alert');
    inlineError.textContent = message;

    const insertionPoint = field.closest('.password-field') || field;
    insertionPoint.insertAdjacentElement('afterend', inlineError);
  }

  function clearFieldError(field) {
    const errorId = field.id ? field.id + '-client-error' : field.name + '-client-error';
    const errorElement = document.getElementById(errorId);

    field.classList.remove('input--invalid');
    field.removeAttribute('aria-invalid');
    removeDescriptionId(field, errorId);

    if (errorElement) {
      errorElement.remove();
    }
  }

  function passwordCharacterCount(value) {
    return Array.from(value).length;
  }

  function addPasswordToggle(field) {
    const wrapper = document.createElement('div');
    wrapper.className = 'password-field';
    field.parentNode.insertBefore(wrapper, field);
    wrapper.appendChild(field);

    const toggleButton = document.createElement('button');
    toggleButton.className = 'password-toggle';
    toggleButton.type = 'button';
    toggleButton.textContent = 'Show';
    toggleButton.setAttribute('aria-label', 'Show password');
    toggleButton.setAttribute('aria-controls', field.id);
    wrapper.appendChild(toggleButton);

    toggleButton.addEventListener('click', function () {
      const shouldShow = field.type === 'password';
      field.type = shouldShow ? 'text' : 'password';
      toggleButton.textContent = shouldShow ? 'Hide' : 'Show';
      toggleButton.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');
    });
  }

  function addPasswordStrengthMeter(form, passwordField) {
    if (!form.querySelector('[name="confirm_password"]')) {
      return null;
    }

    const meter = document.createElement('div');
    meter.className = 'password-strength';

    const track = document.createElement('div');
    track.className = 'password-strength__track';

    const fill = document.createElement('span');
    fill.className = 'password-strength__fill';
    fill.setAttribute('role', 'meter');
    fill.setAttribute('aria-valuemin', '0');
    fill.setAttribute('aria-valuemax', '4');
    fill.setAttribute('aria-valuenow', '0');
    fill.setAttribute('aria-label', 'Password strength');
    track.appendChild(fill);

    const text = document.createElement('small');
    text.className = 'password-strength__label';
    text.textContent = 'Password strength';

    meter.append(track, text);

    const describedIds = (passwordField.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    const hint = describedIds.length ? document.getElementById(describedIds[describedIds.length - 1]) : null;
    const insertionPoint = hint && form.contains(hint)
      ? hint
      : (passwordField.closest('.password-field') || passwordField);
    insertionPoint.insertAdjacentElement('afterend', meter);
    addDescriptionId(passwordField, text.id = passwordField.id + '-strength-label');

    passwordField.addEventListener('input', function () {
      const value = passwordField.value;
      let strength = 0;
      if (passwordCharacterCount(value) >= 8) strength++;
      if (passwordCharacterCount(value) >= 12) strength++;
      if (/\d/.test(value)) strength++;
      if ((/[a-z]/.test(value) && /[A-Z]/.test(value)) || /[^a-zA-Z0-9]/.test(value)) strength++;

      const labels = ['Very weak', 'Weak', 'Fair', 'Good', 'Strong'];
      const level = value === '' ? 0 : strength;
      fill.style.width = (level * 25) + '%';
      fill.setAttribute('aria-valuenow', String(level));
      fill.setAttribute('aria-valuetext', value === '' ? 'No password entered' : labels[level]);
      fill.className = 'password-strength__fill password-strength__fill--' + level;
      text.textContent = value === '' ? 'Password strength' : labels[level];
    });

    return meter;
  }

  // Mirror the server-side rules for helpful feedback; the server remains authoritative.
  function setupFormValidation(form) {
    form.noValidate = true;

    const fields = Array.from(form.querySelectorAll('input, select, textarea'))
      .filter(function (field) {
        return field.type !== 'hidden' && field.type !== 'submit' && field.type !== 'button';
      });
    const passwordField = form.querySelector('input[type="password"][name="password"]');
    const confirmField = form.querySelector('[name="confirm_password"]');
    const purchaseDate = form.querySelector('[name="purchase_date"]');
    const expiryDate = form.querySelector('[name="expiry_date"]');
    const hasPasswordPolicy = Boolean(passwordField && confirmField);
    const touchedFields = new WeakSet();
    let hasAttemptedSubmit = false;

    fields.filter(function (field) {
      return field.type === 'password';
    }).forEach(addPasswordToggle);

    if (passwordField && hasPasswordPolicy) {
      addPasswordStrengthMeter(form, passwordField);
    }

    function errorFor(field) {
      const value = field.value;

      if (field.required && value.trim() === '') {
        return 'Please complete this field.';
      }

      if (field.type === 'email' && value !== '' && field.validity.typeMismatch) {
        return 'Please enter a valid email address.';
      }

      if (field.maxLength > 0 && passwordCharacterCount(value) > field.maxLength) {
        return 'Please keep this to ' + field.maxLength + ' characters or fewer.';
      }

      if (field === passwordField && hasPasswordPolicy && value !== '') {
        if (passwordCharacterCount(value) < 8) {
          return 'Use at least 8 characters.';
        }
        if (!/\d/.test(value)) {
          return 'Include at least one number.';
        }
      }

      if (field === confirmField && value !== '' && passwordField.value !== value) {
        return 'Your passwords do not match.';
      }

      if (
        field === expiryDate
        && purchaseDate
        && purchaseDate.value !== ''
        && value !== ''
        && value < purchaseDate.value
      ) {
        return 'Expiry date cannot be before the purchase date.';
      }

      if (field.type === 'date' && value !== '' && field.validity.badInput) {
        return 'Please enter a valid date.';
      }

      return '';
    }

    function validateField(field) {
      const message = errorFor(field);
      if (message) {
        setFieldError(field, message);
        return false;
      }

      clearFieldError(field);
      return true;
    }

    function validateForm() {
      let isValid = true;
      let firstInvalidField = null;

      fields.forEach(function (field) {
        if (!validateField(field)) {
          isValid = false;
          firstInvalidField = firstInvalidField || field;
        }
      });

      if (firstInvalidField) {
        firstInvalidField.focus();
      }

      return isValid;
    }

    fields.forEach(function (field) {
      field.addEventListener('blur', function () {
        touchedFields.add(field);
        validateField(field);
      });

      field.addEventListener('input', function () {
        if (hasAttemptedSubmit || touchedFields.has(field)) {
          validateField(field);
        }

        if (field === passwordField && confirmField && (hasAttemptedSubmit || touchedFields.has(confirmField))) {
          validateField(confirmField);
        }

        if (field === purchaseDate && expiryDate && (hasAttemptedSubmit || touchedFields.has(expiryDate))) {
          validateField(expiryDate);
        }
      });

      field.addEventListener('change', function () {
        if (field === purchaseDate && expiryDate) {
          validateField(expiryDate);
        } else if (touchedFields.has(field) || hasAttemptedSubmit) {
          validateField(field);
        }
      });
    });

    form.addEventListener('submit', function (event) {
      hasAttemptedSubmit = true;
      if (!validateForm()) {
        event.preventDefault();
      }
    });
  }

  document.querySelectorAll('form.auth-form, form.item-form').forEach(setupFormValidation);

  document.querySelectorAll('.auth-flash').forEach(function (flash) {
    window.setTimeout(function () {
      flash.classList.add('is-dismissing');
      window.setTimeout(function () {
        flash.remove();
      }, 300);
    }, 7000);
  });
});