const requiredTextFields = document.querySelectorAll(
    'input[name="full_name"], input[name="customer_name"], ' +
    'input[name="lead_name"], textarea[name="description"]'
);

for (const field of requiredTextFields) {
    function checkText() {
        const onlySpaces = field.value !== '' && field.value.trim() === '';
        field.setCustomValidity(onlySpaces ? 'Please enter text instead of spaces.' : '');
    }

    field.addEventListener('input', checkText);
    checkText();
}