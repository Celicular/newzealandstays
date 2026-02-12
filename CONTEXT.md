# Project Technical Context & Documentation

## Overview
New Zealand Rentals - A modern vacation rental search platform with booking modals, currency selection, and dark mode support. Built with React, Vite, Tailwind CSS, and Framer Motion.

---

## localStorage Variables & Their Uses

### 1. `selectedLocation`
**Type:** JSON Object  
**Structure:**
```json
{
  "location_name": "string",
  "location_lat": "number",
  "location_long": "number"
}
```

**Purpose:**
- Stores user's selected destination for property search
- Persists location choice across page reloads
- Used to display location in search bar
- Geographic coordinates drive search filtering on listings page

**Default Value:**
- If not set on app load, defaults to: 
  - `location_name`: "New Zealand"
  - `location_lat`: -40.9006
  - `location_long`: 174.886

**Set By:**
- LocationSearchModal.jsx (when user selects from Geoapify API results)
- App.jsx (default on first load)

**Read By:**
- Hero.jsx (displays in search bar)
- Any listing/properties page (for filtering)

---

### 2. `selectedDates`
**Type:** JSON Object  
**Structure:**
```json
{
  "start": "YYYY-MM-DD",
  "end": "YYYY-MM-DD"
}
```

**Purpose:**
- Stores check-in and check-out date range for booking
- Persists across page reloads
- Calculates number of nights for pricing
- Filters available properties based on availability

**Set By:**
- CalendarModal.jsx (when user completes date range selection)

**Read By:**
- Hero.jsx (displays formatted date range in search bar)
- CalendarModal.jsx (loads existing dates when modal opens)
- Booking/availability pages (for availability checking)

**Validation:**
- Past dates are disabled and cannot be selected
- Start date must be before or equal to end date
- Accepts date range selection with smart start/end handling

---

### 3. `selectedGuests`
**Type:** JSON Object  
**Structure:**
```json
{
  "adults": "number (1-16)",
  "children": "number (0-10)",
  "pets": "number (0-5)"
}
```

**Purpose:**
- Stores guest composition for booking
- Persists across page reloads
- Used for availability filtering (occupancy limits)
- Calculates pricing based on guest count

**Set By:**
- GuestsModal.jsx (when user confirms guest selection)

**Read By:**
- Hero.jsx (displays total guest count in search bar)
- GuestsModal.jsx (loads existing values when modal opens)
- Availability/pricing pages (for occupancy calculations)

**Validation:**
- Adults: minimum 1, maximum 16
- Children: minimum 0, maximum 10
- Pets: minimum 0, maximum 5
- Counter buttons disable when limits reached

---

### 4. `selectedCurrency`
**Type:** String (Currency Code)  
**Structure:** 3-letter ISO currency code (e.g., "NZD", "USD", "EUR")

**Purpose:**
- Stores user's preferred currency for price display
- Persists across page reloads
- Auto-selects currency based on selected country

**Default Value:** "NZD" (New Zealand Dollar)

**Set By:**
- CurrencyContext.jsx (when user selects currency/country)
- App initialization (default)

**Read By:**
- Navbar.jsx (displays currency in currency selector button)
- Price display components throughout the app
- Any page showing property pricing

**Related Logic:**
- Automatically updates when country changes
- Uses `getCurrencyByCountry()` utility function

---

### 5. `selectedCountry`
**Type:** String (Country Name)  
**Structure:** Full country name (e.g., "New Zealand", "United States")

**Purpose:**
- Stores user's selected country for currency/pricing context
- Persists across page reloads
- Triggers automatic currency update

**Default Value:** "New Zealand"

**Set By:**
- CurrencyContext.jsx via CurrencyModal
- App initialization (default)

**Read By:**
- Navbar.jsx (displays in currency selector)
- Currency conversion logic
- Any country-specific content/pricing

**Related Logic:**
- Changing country automatically updates currency via `getCurrencyByCountry()`

---

### 6. `theme`
**Type:** String ("light" or "dark")  
**Purpose:**
- Stores user's theme preference
- Persists across page reloads
- Controls dark mode toggle state

**Set By:**
- ThemeContext.jsx (when user toggles theme)

**Read By:**
- ThemeContext.jsx (applies "dark" class to html element)
- All components (via useTheme hook)

---

## Initialization Flow

### On App Load (App.jsx)
1. Checks if `selectedLocation` exists in localStorage
2. If not, sets default to New Zealand with coordinates
3. ThemeProvider initializes theme from localStorage or system preference
4. CurrencyProvider initializes currency (default NZD) from localStorage

### When User Interacts
1. **Location Selection** → LocationSearchModal saves to localStorage
2. **Date Selection** → CalendarModal saves to localStorage
3. **Guest Count** → GuestsModal saves to localStorage
4. **Currency/Country** → CurrencyModal/Context saves to localStorage
5. **Theme Toggle** → ThemeContext saves to localStorage

---

## Component Dependencies

### modals/LocationSearchModal.jsx
- **Reads:** None initially
- **Writes:** `selectedLocation`
- **External APIs:** Geoapify Geocoding API (NZ only)
- **Key Props:** `isOpen`, `onClose`, `onSelectLocation`

### modals/CalendarModal.jsx
- **Reads:** `selectedDates` (on modal open)
- **Writes:** `selectedDates`
- **Key Props:** `isOpen`, `onClose`, `onDateSelect`
- **Features:** Dual month view, date range selection, night calculation

### modals/GuestsModal.jsx
- **Reads:** `selectedGuests` (on modal open)
- **Writes:** `selectedGuests`
- **Key Props:** `isOpen`, `onClose`, `onSelectGuests`
- **Features:** Counter buttons with min/max limits, summary display

### components/Hero.jsx
- **Reads:** All 3 booking-related localStorage items
- **Writes:** None (delegates to modals)
- **Displays:** Glassmorphic search bar with 4 fields + modals

### components/Navbar.jsx
- **Reads:** `selectedCurrency`, `selectedCountry`
- **Displays:** Currency selector button

### context/CurrencyContext.jsx
- **Manages:** `selectedCurrency`, `selectedCountry`
- **Features:** Auto-currency update on country change

### context/ThemeContext.jsx
- **Manages:** `theme`
- **Features:** Adds/removes "dark" class on html element

---

## API Integration

### Geoapify Geocoding API
- **Endpoint:** `https://api.geoapify.com/v1/geocode/autocomplete`
- **Key:** `068dfbe8b45a4a1a9584374a3db736e2`
- **Filter:** Limited to New Zealand only (`countrycode:nz`)
- **Debounce:** 1000ms (1 second between requests)
- **Max Results:** 8 suggestions per query

**Response Format:**
```json
{
  "features": [
    {
      "properties": {
        "city": "string",
        "name": "string",
        "address_line1": "string",
        "address_line2": "string"
      },
      "geometry": {
        "coordinates": [longitude, latitude]
      }
    }
  ]
}
```

---

## Styling System

### CSS Variables (Tailwind Config)
Located in `tailwind.config.js` theme extension:
- `--deep-forest`: #0d1410 (Dark green)
- `--alpine-mist`: #e8ebe6 (Light beige)
- `--soft-stone`: #d4d4d4 (Light gray)
- `--warm-sand`: #f5f5f0 (Off-white)
- `--muted-gold`: #c9a961 (Gold accent)
- `--glacier-blue`: #7ab8d4 (Blue accent)
- `--charcoal-moss`: #1a1e1a (Dark green-gray)

### Dark Mode
- Enabled via `darkMode: ["class", "html.dark"]` in tailwind.config.js
- Automatically applies when `dark` class added to `<html>` element
- All modals and components have dark mode variants

### Responsive Breakpoints
- Mobile: default (< 768px)
- Tablet: `md:` (≥ 768px)
- Desktop: `lg:` (≥ 1024px)

---

## Error Handling

### localStorage Errors
- Try-catch blocks wrap all localStorage JSON parsing
- Logged to console for debugging
- Falls back to initial state if parsing fails

### API Errors
- Geoapify errors logged to console
- Empty suggestions array returned on error
- User sees "No locations found" message

---

## Performance Optimizations

1. **Debounced Search:** 1 second delay before API calls
2. **Lazy Loading:** Images in Hero use `loading="lazy"`
3. **Memo/Rerender Prevention:** Calendar month rendering optimized
4. **Animation Staggering:** Suggestion items animate with delay offset
5. **CSS Containment:** Modals use proper z-index layering

---

## Browser Compatibility

- Modern browsers supporting ES6+
- localStorage support required
- CSS Grid and Flexbox supported
- CSS custom properties supported
- Media query support for responsive design

---

## Future Enhancements

- [ ] IndexedDB fallback for larger data
- [ ] Sync localStorage across tabs/windows
- [ ] Guest profiles/saved travelers
- [ ] Price range filtering
- [ ] Advanced search filters (amenities, rating, etc.)
- [ ] Search history in localStorage
- [ ] Booking confirmation storage

---

## Development Notes

### Testing localStorage
```javascript
// View all stored data
console.log(localStorage);

// Check specific item
console.log(JSON.parse(localStorage.getItem('selectedLocation')));

// Clear all (dev reset)
localStorage.clear();
```

### Adding New localStorage Variable
1. Create state in appropriate context/component
2. Add useEffect to load from localStorage on mount
3. Add setItem call when value changes
4. Document in CONTEXT.md

### Debugging Dark Mode
- Check if `dark` class on `<html>` element
- Verify tailwind.config.js has `darkMode: ["class", ...]`
- Test with browser DevTools

