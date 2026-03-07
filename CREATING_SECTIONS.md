# Creating Custom Sections — Staff Guide

This guide explains how to add new reusable Bootstrap 5 sections to the **binod/bootstrap-snippet** library.

---

## Overview

Sections are defined in JSON files inside:

```
resources/sections/          ← bundled with the package (default)
resources/bootstrap-snippet/sections/   ← published/custom location (after vendor:publish)
```

Each JSON file represents a **category** and contains an array of section definitions.

---

## Step 1 — Publish the sections (one-time)

Run this command in your Laravel application to copy the default sections to your app so you can customise them:

```bash
php artisan vendor:publish --tag=bootstrap-snippet-sections
```

Your custom sections now live in `resources/bootstrap-snippet/sections/`. The package loads from this directory first, falling back to the bundled defaults.

---

## Step 2 — Create or edit a category JSON file

Each file in `resources/bootstrap-snippet/sections/` must follow this structure:

```json
{
    "sections": [
        {
            "key":       "my-unique-section-key",
            "name":      "Human Readable Name",
            "category":  "hero",
            "thumbnail": "https://placehold.co/400x250/6366f1/white?text=My+Section",
            "html":      "<section>…{{heading}}…</section>",
            "fields": [
                {
                    "key":     "heading",
                    "type":    "text",
                    "label":   "Heading",
                    "default": "Your Heading Here"
                }
            ]
        }
    ]
}
```

**Rules:**
- `key` must be **globally unique** across all sections. Use a slug like `hero-my-company`.
- `category` must be a lowercase slug: `hero`, `features`, `cta`, `testimonials`, `pricing`, `content`, `faq`, `footer`, `gallery`, `contact` — or any new category name you choose.
- `thumbnail` can be a URL or a relative path to a preview image.

---

## Step 3 — Write the HTML template

Use standard **Bootstrap 5** HTML. Mark every editable part with a placeholder:

- **Text / content**: `{{my_field_key}}`  
- **Image src**: `{{image_field_key}}`
- **URL (href)**: `{{link_field_key}}`
- **Color (inline style)**: `{{color_field_key}}`

Also add a `data-bs-field="field_key"` attribute for editor identification:

```html
<section class="py-5">
  <div class="container">
    <h2 data-bs-field="heading">{{heading}}</h2>
    <p data-bs-field="body_text">{{body_text}}</p>
    <img src="{{hero_image}}" data-bs-field="hero_image" class="img-fluid">
    <a href="{{cta_url}}" data-bs-field="cta_text">{{cta_text}}</a>
  </div>
</section>
```

---

## Step 4 — Define editable fields

Each entry in the `fields` array maps to one editor input. Supported field types:

| `type`     | Editor input        | Use for                          |
|------------|---------------------|----------------------------------|
| `text`     | Single-line input   | Headings, labels, short text     |
| `textarea` | Multi-line textarea | Paragraphs, descriptions         |
| `url`      | URL input           | Links, button hrefs              |
| `image`    | Upload + URL input  | Images (src attributes)          |
| `color`    | Color picker + text | Background / text colours        |

**Field definition:**

```json
{
    "key":     "hero_image",
    "type":    "image",
    "label":   "Hero Image",
    "default": "https://placehold.co/600x400/e2e8f0/475569?text=Hero"
}
```

---

## Step 5 — Test your section

1. Restart your Laravel server (or run `php artisan config:clear && php artisan view:clear`)
2. Open the Snippet Builder (`/snippet-builder`)
3. Create or edit a component
4. Your new section should appear in the Section Library under its category
5. Click it to add it to the canvas and verify all fields are editable

---

## Full example — "Company Intro" section

**File:** `resources/bootstrap-snippet/sections/content.json`

Add this object inside the `sections` array:

```json
{
    "key":       "content-company-intro",
    "name":      "Company Intro",
    "category":  "content",
    "thumbnail": "https://placehold.co/400x250/0f172a/white?text=Company+Intro",
    "html": "<section class=\"py-5\" style=\"background-color: {{bg_color}};\">\n  <div class=\"container\">\n    <div class=\"row align-items-center g-5\">\n      <div class=\"col-lg-6\">\n        <h2 class=\"display-5 fw-bold mb-3\" data-bs-field=\"heading\">{{heading}}</h2>\n        <p class=\"lead text-muted mb-4\" data-bs-field=\"body_text\">{{body_text}}</p>\n        <a href=\"{{btn_url}}\" class=\"btn btn-dark btn-lg\" data-bs-field=\"btn_text\">{{btn_text}}</a>\n      </div>\n      <div class=\"col-lg-6\">\n        <img src=\"{{image}}\" alt=\"Company\" class=\"img-fluid rounded-4 shadow-lg\" data-bs-field=\"image\">\n      </div>\n    </div>\n  </div>\n</section>",
    "fields": [
        { "key": "heading",   "type": "text",     "label": "Heading",    "default": "Who We Are" },
        { "key": "body_text", "type": "textarea", "label": "Body Text",  "default": "We are a passionate team dedicated to excellence." },
        { "key": "btn_text",  "type": "text",     "label": "Button",     "default": "Learn More" },
        { "key": "btn_url",   "type": "url",      "label": "Button URL", "default": "#" },
        { "key": "image",     "type": "image",    "label": "Image",      "default": "https://placehold.co/600x400/e2e8f0/475569?text=Company" },
        { "key": "bg_color",  "type": "color",    "label": "Background", "default": "#ffffff" }
    ]
}
```

---

## Tips

- **Category names** appear as filter pills in the library. Choose meaningful, short names.
- **Thumbnails** are displayed at 80px height — use a 4:2.5 aspect ratio (e.g. 400×250px).
- **Keep keys unique** — duplicate keys silently overwrite each other. Use a prefix like `mycompany-hero-1`.
- **Avoid raw Blade syntax** (`{{ }}`) inside your HTML strings — use the `{{field_key}}` placeholder syntax instead.
- After adding new sections, run: `php artisan view:clear`
