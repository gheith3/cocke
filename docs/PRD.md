# PRD: Coke — Premium Drinks Showcase Website

**Version:** 1.0  
**Date:** 2026-05-29  
**Author:** Product Manager (Fahim)  
**Status:** Draft  
**Project:** coke  
**Client:** Lumen & Quill Studio

---

## 1. Executive Summary

Coke is a modern, high-animation public website that showcases a curated collection of Coke-branded drinks. The site educates visitors about each drink’s ingredients through visually rich, animated presentations, and provides a polished “Contact Us” channel for inquiries. The design language is bold, energetic, and unmistakably red — reflecting the iconic Coke brand — while leveraging Tailwind CSS for a responsive, pixel-perfect UI.

**Problem Statement:**  
There is no dedicated digital experience that presents Coke drink offerings with ingredient transparency in a visually engaging, brand-forward way. Existing product pages are static and fail to capture the energy of the brand.

**Product Vision:**  
Create an immersive, animation-rich web experience that makes exploring Coke drinks feel exciting and modern, while clearly communicating ingredient information and enabling effortless customer contact.

**Success Metrics:**
- Page load time < 3s on 3G
- Lighthouse Performance ≥ 90
- Lighthouse Accessibility ≥ 95 (WCAG 2.1 AA)
- Contact form submission success rate ≥ 98%
- Bounce rate < 40% on landing page

---

## 2. Goals & Non-Goals

### Goals
- Build a visually stunning, animation-heavy public website for Coke drinks.
- Showcase each drink with high-quality imagery, ingredient breakdowns, and nutritional highlights.
- Provide a fully functional, validated “Contact Us” form.
- Deliver a responsive experience across desktop, tablet, and mobile.
- Achieve WCAG 2.1 AA accessibility compliance.

### Non-Goals (What We’re NOT Doing)
- No e-commerce or checkout functionality.
- No user accounts, authentication, or membership system.
- No blog, news, or CMS-driven editorial content.
- No API layer or mobile app.
- No real-time chat or AI assistant.

---

## 3. User Personas

### Persona 1: Alex — The Health-Conscious Consumer
- **Age:** 28
- **Role:** Fitness enthusiast, occasional soft-drink consumer
- **Goals:** Quickly understand what goes into a drink before purchasing; compare ingredients across variants.
- **Pain points:** Ingredient lists buried in PDFs or tiny print; hard to find nutritional info on mobile.
- **Tech savviness:** High — uses phone for most browsing.

### Persona 2: Jordan — The Brand Curious Shopper
- **Age:** 35
- **Role:** Parent, grocery shopper
- **Goals:** Discover new Coke variants; feel confident about what the family is drinking.
- **Pain points:** Overwhelmed by too many product pages; wants a single beautiful destination.
- **Tech savviness:** Medium — prefers desktop for research, mobile for quick lookups.

### Persona 3: Taylor — The Event Planner
- **Age:** 42
- **Role:** Corporate event coordinator
- **Goals:** Contact Coke for bulk orders or partnership inquiries; find product specs fast.
- **Pain points:** Contact forms that feel like black holes; no confirmation or follow-up.
- **Tech savviness:** Medium — expects professional, fast-loading pages.

---

## 4. User Stories

### Story 1: Browse Drinks Collection
> As a visitor, I want to see all available Coke drinks in a visually appealing grid so that I can explore the product range.

**Acceptance Criteria:**
- [ ] Landing page displays a hero section with animated brand intro.
- [ ] A “Our Drinks” section lists all drinks in a responsive grid (1 col mobile, 2 col tablet, 3–4 col desktop).
- [ ] Each card shows: drink name, thumbnail image, short tagline, and a “View Details” CTA.
- [ ] Cards animate in on scroll (fade + translate-Y) using a performant CSS/JS approach.
- [ ] Clicking a card navigates to the drink detail page.

**Priority:** P0  
**Effort:** M

---

### Story 2: View Drink Ingredients
> As a visitor, I want to see a detailed breakdown of ingredients for each drink so that I can make an informed choice.

**Acceptance Criteria:**
- [ ] Drink detail page displays: hero image, drink name, description, and an “Ingredients” section.
- [ ] Ingredients are listed with icons or visual badges (e.g., sugar, caffeine, natural flavors).
- [ ] Nutritional highlights (calories, sugar content) are shown in a compact, animated panel.
- [ ] A “Back to Drinks” button returns to the collection with smooth page transition.
- [ ] URL is SEO-friendly: `/drinks/{slug}`.

**Priority:** P0  
**Effort:** M

---

### Story 3: Submit Contact Form
> As a visitor, I want to send a message through a contact form so that I can ask questions or request information.

**Acceptance Criteria:**
- [ ] A “Contact Us” page is accessible from the main navigation and footer.
- [ ] Form fields: Full Name (required), Email (required, valid format), Subject (dropdown: General Inquiry, Partnership, Bulk Order, Feedback), Message (required, min 20 chars).
- [ ] Client-side validation with inline error messages.
- [ ] Server-side validation returns 422 with field-level errors.
- [ ] On success, user sees a confirmation message and receives a copy via email (if opted in).
- [ ] Form submission is protected by a honeypot field (no CAPTCHA to preserve UX).
- [ ] Submissions are stored in the database and visible in the Filament admin panel.

**Priority:** P0  
**Effort:** M

---

### Story 4: Experience High-Quality Animations
> As a visitor, I want the site to feel dynamic and modern through smooth animations so that the brand feels premium.

**Acceptance Criteria:**
- [ ] Hero section features a continuous, subtle animated background (e.g., floating bubbles, gradient shifts, or parallax layers).
- [ ] Scroll-triggered animations on all major sections (fade, slide, scale) using IntersectionObserver or GSAP.
- [ ] Drink cards have a hover effect (lift + shadow + slight scale).
- [ ] Page transitions between routes are smooth (no full white flash).
- [ ] Animations respect `prefers-reduced-motion` and degrade gracefully.
- [ ] No animation causes layout shift (CLS < 0.1).

**Priority:** P1  
**Effort:** L

---

### Story 5: Responsive & Accessible Experience
> As a visitor using a screen reader or mobile device, I want the site to be fully usable so that I am not excluded.

**Acceptance Criteria:**
- [ ] All images have descriptive `alt` text.
- [ ] Color contrast ratios meet WCAG 2.1 AA (4.5:1 for normal text, 3:1 for large text).
- [ ] Focus states are visible on all interactive elements.
- [ ] Navigation is keyboard-accessible (Tab, Enter, Escape).
- [ ] Site is fully responsive: 320px → 2560px widths.
- [ ] Semantic HTML5 elements (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`) are used.

**Priority:** P0  
**Effort:** M

---

## 5. Functional Requirements

### Feature 1: Public Website (Livewire 4 + Tailwind CSS)
**Description:**  
A multi-page public site built as Livewire 4 full-page components, styled with Tailwind CSS v4.

**Pages:**
| Page | Route | Livewire Component |
|---|---|---|
| Home (Landing) | `/` | `HomePage` |
| Drinks Collection | `/drinks` | `DrinksIndexPage` |
| Drink Detail | `/drinks/{slug}` | `DrinkDetailPage` |
| Contact Us | `/contact` | `ContactPage` |

**User Flows:**
1. Visitor lands on Home → scrolls to “Our Drinks” → clicks a card → views Drink Detail → clicks “Back to Drinks” or navigates to Contact.
2. Visitor clicks “Contact Us” in nav → fills form → submits → sees success message.

**Edge Cases:**
- Unknown drink slug → 404 page with animated illustration.
- Form validation failure → inline errors, no data loss.
- JavaScript disabled → site remains functional (graceful degradation of animations).

**Error States:**
- 404: Custom branded page with return link.
- 500: Generic error page (no stack trace exposed).
- Form: Field-level validation errors.

**Dependencies:**
- Drink data managed via Filament admin (seeded initially).
- Contact submissions stored in `contacts` table.

---

### Feature 2: Drink Management (Filament 5 Admin)
**Description:**  
Administrators manage drinks, ingredients, and contact submissions through the Filament dashboard.

**Resources:**
| Resource | Purpose |
|---|---|
| `DrinkResource` | CRUD for drinks (name, slug, description, image, ingredients, nutrition facts, is_active) |
| `IngredientResource` | CRUD for reusable ingredients (name, icon, description) |
| `ContactSubmissionResource` | Read-only list of contact form submissions with export |

**Admin Capabilities:**
- Create, edit, soft-delete drinks.
- Attach/detach ingredients to drinks (many-to-many).
- Toggle drink visibility (`is_active`).
- View, filter, and export contact submissions.

---

### Feature 3: Contact Form
**Description:**  
A validated, stored, and email-notified contact form.

**Fields:**
| Field | Type | Rules |
|---|---|---|
| full_name | string | required, max:255 |
| email | email | required, email:rfc,dns |
| subject | enum | required, in:General Inquiry,Partnership,Bulk Order,Feedback |
| message | text | required, min:20, max:5000 |
| honeypot | hidden | must be empty |

**Notifications:**
- Admin email alert on new submission (queued via Redis).
- Optional auto-reply to user confirming receipt.

---

## 6. Non-Functional Requirements

| Category | Requirement |
|---|---|
| **Performance** | First Contentful Paint < 1.5s; Largest Contentful Paint < 2.5s; Time to Interactive < 3.5s |
| **Security** | OWASP Top 10 compliance; CSRF protection on all forms; XSS prevention via Blade escaping; SQL injection prevention via Eloquent |
| **Accessibility** | WCAG 2.1 AA; `prefers-reduced-motion` support; semantic HTML; ARIA labels where needed |
| **Scalability** | Supports 1,000 concurrent visitors; page cached via Laravel cache where appropriate |
| **Browser Support** | Chrome 120+, Firefox 120+, Safari 17+, Edge 120+; mobile Safari & Chrome |
| **SEO** | Meta tags per page; Open Graph tags; structured data (JSON-LD) for drinks; sitemap.xml |

---

## 7. Analytics & Metrics

### Events to Track
| Event | Trigger |
|---|---|
| `page_view` | Every route change |
| `drink_card_click` | Click on drink card |
| `drink_detail_view` | Load drink detail page |
| `contact_form_submit` | Successful form submission |
| `contact_form_error` | Validation error on form |
| `cta_click` | Click any primary CTA button |

### Success Metrics
- Average session duration > 2 minutes
- Drink detail page views / session ≥ 2
- Contact form conversion rate ≥ 5% of unique visitors
- 0 critical accessibility violations in Lighthouse

### Failure Metrics
- Contact form error rate > 2%
- 404 error rate > 1%
- Page load time > 3s on mobile

---

## 8. Release Plan

### MVP (v1.0) — Target: Sprint 1–2
- [ ] Home page with animated hero
- [ ] Drinks collection grid
- [ ] Drink detail page with ingredients
- [ ] Contact form with validation + admin panel
- [ ] Filament admin for drinks & submissions
- [ ] Responsive design + accessibility baseline

### v1.1 — Post-MVP
- [ ] Advanced animations (parallax, 3D card tilt)
- [ ] Drink comparison tool
- [ ] Social sharing on drink pages
- [ ] Newsletter signup component

### v1.2 — Future
- [ ] Multi-language support (i18n)
- [ ] User-generated reviews on drinks
- [ ] Integration with external nutrition API

---

## 9. Design Requirements

### Color Palette
| Token | Value | Usage |
|---|---|---|
| `--color-primary` | `#F40009` | Brand red — buttons, accents, hero bg |
| `--color-primary-dark` | `#C00007` | Hover states, shadows |
| `--color-secondary` | `#FFFFFF` | Text on dark backgrounds, cards |
| `--color-background` | `#0A0A0A` | Dark sections, footer |
| `--color-surface` | `#1A1A1A` | Cards, panels |
| `--color-text` | `#F5F5F5` | Body text on dark |
| `--color-muted` | `#A0A0A0` | Secondary text, labels |

### Typography
- **Headings:** Inter or similar geometric sans-serif, bold weights (700–900)
- **Body:** Inter, regular (400), line-height 1.6
- **Scale:** Hero 64px / H1 48px / H2 36px / H3 24px / Body 16px / Small 14px

### Animation Guidelines
- **Easing:** `cubic-bezier(0.25, 0.46, 0.45, 0.94)` for entrances; `cubic-bezier(0.34, 1.56, 0.64, 1)` for playful bounces
- **Durations:** 300ms for micro-interactions; 600–800ms for scroll reveals; 1200ms for hero sequences
- **Performance:** Use `transform` and `opacity` only; avoid animating `width`, `height`, `top`, `left`
- **Reduced Motion:** All animations disabled when `prefers-reduced-motion: reduce` is active

### Component Patterns
- **Buttons:** Pill-shaped, primary red with white text; hover: scale(1.03) + shadow; active: scale(0.98)
- **Cards:** Rounded-xl (16px), dark surface, subtle border; hover: lift + glow shadow
- **Navigation:** Fixed top, transparent → solid on scroll; mobile: full-screen overlay menu
- **Forms:** Floating labels, red focus rings, inline validation icons

---

## 10. Technical Requirements

### Stack
| Layer | Technology |
|---|---|
| Framework | Laravel 13, PHP 8.4 |
| Admin Dashboard | Filament 5 |
| Public Website | Livewire 4, Tailwind CSS v4 |
| Database | PostgreSQL 16 |
| Cache & Queues | Redis (Predis) |
| Email | Resend |
| Testing | Pest 4 |
| Containerisation | Docker + Nginx + PHP-FPM |

### Data Models

**Drink**
| Field | Type | Notes |
|---|---|---|
| id | uuid (PK) | |
| name | string | |
| slug | string | unique, indexed |
| description | text | |
| tagline | string | short catchy phrase |
| image | string | URL/path to image |
| calories | integer | per serving |
| sugar_content | string | e.g., "39g per 12oz" |
| is_active | boolean | default true |
| created_by_id | uuid | FK → users |
| timestamps | | |
| softDeletes | | |

**Ingredient**
| Field | Type | Notes |
|---|---|---|
| id | uuid (PK) | |
| name | string | |
| icon | string | emoji or SVG identifier |
| description | text | |
| timestamps | | |

**drink_ingredient (pivot)**
| Field | Type | Notes |
|---|---|---|
| drink_id | uuid | FK |
| ingredient_id | uuid | FK |

**ContactSubmission**
| Field | Type | Notes |
|---|---|---|
| id | uuid (PK) | |
| full_name | string | |
| email | string | |
| subject | string | enum values |
| message | text | |
| ip_address | string | nullable |
| user_agent | string | nullable |
| timestamps | | |

### Routes
```php
// Public website (web.php)
Route::get('/', HomePage::class)->name('home');
Route::get('/drinks', DrinksIndexPage::class)->name('drinks.index');
Route::get('/drinks/{slug}', DrinkDetailPage::class)->name('drinks.show');
Route::get('/contact', ContactPage::class)->name('contact');
```

### Key Dependencies
- `livewire/livewire:^4.0`
- `filament/filament:^5.0`
- `spatie/laravel-permission`
- `spatie/laravel-activitylog`
- `intervention/image`
- `resend/resend-php`

---

## 11. Open Questions

1. Should the site support dark/light mode toggle, or is dark-only acceptable?
2. Are there specific Coke brand assets (logos, fonts, imagery) to be provided by the client?
3. Should drink images be uploaded via Filament or pulled from an external CDN?
4. Is there a preferred email address for admin notifications from the contact form?
5. Should we implement a simple “Coming Soon” drink teaser feature for upcoming releases?

---

## 12. Appendix

### A. Reference Links
- [Tailwind CSS v4 Docs](https://tailwindcss.com/docs)
- [Livewire 4 Docs](https://livewire.laravel.com/docs)
- [Filament 5 Docs](https://filamentphp.com/docs)
- [WCAG 2.1 AA Guidelines](https://www.w3.org/WAI/WCAG21/quickref/)

### B. Asset Requirements
- Hero background video or high-res animated image
- Drink product photography (1 per drink, high resolution)
- Ingredient icon set (SVG, 24×24)
- Coke brand logo (SVG, white and red variants)

### C. File Structure (Website Layer)
```
app/Livewire/Website/
├── HomePage.php
├── DrinksIndexPage.php
├── DrinkDetailPage.php
├── ContactPage.php
└── Components/
    ├── Navbar.php
    ├── Footer.php
    ├── DrinkCard.php
    ├── IngredientBadge.php
    ├── AnimatedSection.php
    └── ContactForm.php

resources/views/livewire/website/
├── home-page.blade.php
├── drinks-index-page.blade.php
├── drink-detail-page.blade.php
├── contact-page.blade.php
└── components/
    ├── navbar.blade.php
    ├── footer.blade.php
    ├── drink-card.blade.php
    ├── ingredient-badge.blade.php
    ├── animated-section.blade.php
    └── contact-form.blade.php
```

---

*End of PRD*
