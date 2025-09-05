# Test-Daniel Form

## Usage

**In posts/pages:**
```
[mpg_contact_form]
```
or
```
[test_daniel_form]
```

**In PHP templates:**
```php
<?php echo do_shortcode('[mpg_contact_form]'); ?>
```

## Features
- Contact form with validation
- Email sending to admin
- HubSpot integration (optional)
- Success/error messages
- Mobile responsive

## Setup
1. Activate plugin
2. Go to Settings → Test-Daniel Form
3. Configure recipient email
4. Add shortcode to your page/footer

## Form Fields
- First Name (required)
- Last Name (required)
- Email (required, validated)
- Subject (required)
- Message (required)

## Template Placeholders
Use in email templates: `{first_name}`, `{last_name}`, `{email}`, `{subject}`, `{message}`, `{site_name}`, `{page_url}`, `{datetime}`
