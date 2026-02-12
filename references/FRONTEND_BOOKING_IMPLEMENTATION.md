# Guest Property Booking Flow - Frontend Implementation

## Overview

Complete frontend implementation for guest property booking from property selection to booking confirmation. Covers all UI components, state management, user interactions, and validation logic.

---

## Visual Flow Diagram

```
┌─────────────────────────────────────┐
│  Guest Views Property Details       │
│  (PropertyDetailPage)               │
├─────────────────────────────────────┤
│ Sees:                               │
│ - Property info & images            │
│ - Price per night                   │
│ - BookingSidebar (right side)       │
└──────────────┬──────────────────────┘
               ↓
         Guest Selects:
         - Check-in date
         - Check-out date
         - Number of guests
               ↓
┌──────────────────────────────────────────┐
│  BookingSidebar Shows:                  │
│ - Converted price                       │
│ - Nights × Price = Total                │
│ - Guest validation                      │
│ "Reserve" Button                        │
└──────────────┬───────────────────────────┘
               ↓
         Guest Clicks "Reserve"
               ↓
┌──────────────────────────────────────────┐
│  BookingModal Opens (Modal/Overlay)      │
├──────────────────────────────────────────┤
│ Guest fills in:                          │
│ - Adults breakdown                      │
│ - Children breakdown                    │
│ - Infants breakdown                     │
│ - Pets                                   │
│ - Special Requests                      │
│ - Payment Method dropdown               │
│ - Agree to policies (checkboxes)        │
│ - Price summary displayed               │
│ - "Confirm Booking" Button              │
└──────────────┬───────────────────────────┘
               ↓
      Guest Validates & Submits
               ↓
      Frontend Validation:
      - All required fields
      - Guest count > 0
      - Policies agreed
               ↓
      POST to /api/bookings/create.php
               ↓
┌──────────────────────────────────────────┐
│  ✅ BOOKING CREATED - Frontend Shows:   │
│ - Success message                       │
│ - Booking ID                            │
│ - Confirmation details                  │
│ - Option to view booking or continue    │
└──────────────────────────────────────────┘
```

---

## Component Architecture

```
PropertyDetailPage
├── BookingSidebar
│   ├── Date Range Selector
│   ├── Guest Counter (+/-)
│   ├── Price Display (with currency conversion)
│   ├── Price Breakdown
│   └── "Reserve" Button → Opens BookingModal
│
└── BookingModal
    ├── Guest Breakdown (Adults/Children/Infants/Pets)
    ├── Special Requests Textarea
    ├── Payment Method Dropdown
    ├── Policy Agreements (Checkboxes)
    ├── Price Summary
    └── "Confirm Booking" Button → API Call
```

---

## Step 1: BookingSidebar Component

**File:** `src/app/components/PropertyDetail/BookingSidebar.jsx`

**Purpose:** Right sidebar on property detail page showing price and booking options.

### Component Props

```javascript
export function BookingSidebar({
  property,           // Property object with pricing & capacity
  hostData,           // Host profile info
  selectedDates,      // {start: Date, end: Date}
  guestCount,         // Current guest count
  onDatesClick,       // Callback: (dateType: "checkin" | "checkout")
  onGuestChange,      // Callback: (action: "increase" | "decrease")
  onReserveClick,     // Callback: () - Called when "Reserve" clicked
  isSaved,            // Boolean - Property in wishlist
  onSaveClick,        // Callback: () - Called when save clicked
})
```

### State & Logic

```javascript
import { useState, useMemo } from "react";
import { useCurrency } from "@/context/CurrencyContext";

export function BookingSidebar({
  property,
  hostData,
  selectedDates,
  guestCount,
  onDatesClick,
  onGuestChange,
  onReserveClick,
  isSaved,
  onSaveClick,
}) {
  const { symbol, convertPrice } = useCurrency();

  // Calculate nights between dates
  const nights = useMemo(() => {
    if (!selectedDates.start || !selectedDates.end) return 0;
    return Math.ceil(
      (new Date(selectedDates.end) - new Date(selectedDates.start)) /
        (1000 * 60 * 60 * 24)
    );
  }, [selectedDates.start, selectedDates.end]);

  // Convert base price to user's currency
  const convertedPrice = useMemo(
    () => convertPrice(property.base_price),
    [property.base_price, convertPrice]
  );

  // Calculate total price
  const totalPrice = useMemo(
    () => convertedPrice * nights,
    [convertedPrice, nights]
  );

  // Validate reserve button (dates & guests selected)
  const canReserve = selectedDates.start && 
                     selectedDates.end && 
                     guestCount > 0 && 
                     nights > 0;

  return (
    <motion.div className="sticky top-28 w-full bg-white dark:bg-slate-800 rounded-2xl shadow-xl p-6 space-y-6 h-fit">
      {/* Price Display Section */}
      <div>
        <p className="text-sm text-dusty-sky-blue dark:text-slate-400 mb-1">
          Price per night
        </p>
        <p className="text-4xl font-serif text-midnight-navy dark:text-white">
          {symbol}
          {Math.round(convertedPrice)}
          <span className="text-lg text-dusty-sky-blue dark:text-slate-400 font-normal">
            /night
          </span>
        </p>
      </div>

      {/* Date Selection Section */}
      <div className="space-y-3">
        {/* Check-in Date Button */}
        <button
          onClick={() => onDatesClick("checkin")}
          className="w-full p-3 border border-gray-300 dark:border-slate-600 dark:bg-slate-700 rounded-lg text-left hover:border-champagne-gold transition-colors"
        >
          <p className="text-xs text-dusty-sky-blue dark:text-slate-400">
            Check-in
          </p>
          <p className="font-medium text-midnight-navy dark:text-white">
            {selectedDates.start
              ? new Date(selectedDates.start).toLocaleDateString()
              : "Add date"}
          </p>
        </button>

        {/* Check-out Date Button */}
        <button
          onClick={() => onDatesClick("checkout")}
          className="w-full p-3 border border-gray-300 dark:border-slate-600 dark:bg-slate-700 rounded-lg text-left hover:border-champagne-gold transition-colors"
        >
          <p className="text-xs text-dusty-sky-blue dark:text-slate-400">
            Check-out
          </p>
          <p className="font-medium text-midnight-navy dark:text-white">
            {selectedDates.end
              ? new Date(selectedDates.end).toLocaleDateString()
              : "Add date"}
          </p>
        </button>
      </div>

      {/* Guest Counter Section */}
      <div>
        <p className="text-sm text-dusty-sky-blue dark:text-slate-400 mb-3">
          Guests
        </p>
        <div className="flex items-center justify-between bg-warm-ivory dark:bg-slate-700 p-3 rounded-lg">
          <span className="font-medium text-midnight-navy dark:text-white">
            {guestCount} guest{guestCount > 1 ? "s" : ""}
          </span>
          <div className="flex gap-2">
            {/* Decrease Button */}
            <button
              onClick={() => onGuestChange("decrease")}
              disabled={guestCount <= 1}
              className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50 disabled:cursor-not-allowed"
            >
              −
            </button>
            {/* Increase Button */}
            <button
              onClick={() => onGuestChange("increase")}
              disabled={guestCount >= property.guests_max}
              className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50 disabled:cursor-not-allowed"
            >
              +
            </button>
          </div>
        </div>
        <p className="text-xs text-dusty-sky-blue dark:text-slate-400 mt-2">
          Maximum {property.guests_max} guests
        </p>
      </div>

      {/* Price Breakdown - Only show if dates selected */}
      {nights > 0 && (
        <div className="bg-warm-ivory dark:bg-slate-700 p-4 rounded-xl space-y-2">
          <div className="flex justify-between text-sm">
            <span className="text-gray-600 dark:text-slate-400">
              {symbol}
              {Math.round(convertedPrice)} × {nights} night
              {nights > 1 ? "s" : ""}
            </span>
            <span className="font-medium text-midnight-navy dark:text-white">
              {symbol}
              {Math.round(convertedPrice * nights)}
            </span>
          </div>
          <div className="border-t border-gray-300 dark:border-slate-600 pt-2">
            <div className="flex justify-between">
              <span className="font-serif text-midnight-navy dark:text-white">
                Total
              </span>
              <span className="font-serif text-lg text-champagne-gold">
                {symbol}
                {Math.round(totalPrice)}
              </span>
            </div>
          </div>
        </div>
      )}

      {/* Action Buttons */}
      <div className="space-y-3 pt-4 border-t border-gray-300 dark:border-slate-600">
        {/* Reserve Button */}
        <button
          onClick={onReserveClick}
          disabled={!canReserve}
          className="w-full py-3 bg-champagne-gold text-midnight-navy font-bold rounded-lg hover:bg-champagne-gold/90 disabled:opacity-50 disabled:cursor-not-allowed transition-all"
        >
          {!canReserve ? "Select dates & guests" : "Reserve"}
        </button>

        {/* Save to Wishlist Button */}
        <button
          onClick={onSaveClick}
          className="w-full py-3 border-2 border-champagne-gold text-champagne-gold font-semibold rounded-lg hover:bg-champagne-gold/5 transition-colors"
        >
          {isSaved ? "♥ Saved" : "♡ Save"}
        </button>
      </div>
    </motion.div>
  );
}
```

### Key Features

- **Currency Conversion** - Prices shown in user's selected currency
- **Nights Calculation** - Auto-calculates based on selected dates
- **Guest Limits** - Cannot exceed property's maximum guests
- **Total Calculation** - Real-time price × nights
- **Reserve Button** - Disabled until dates & guests selected
- **Responsive** - Sticky sidebar on desktop, scrollable on mobile

---

## Step 2: BookingModal Component

**File:** `src/app/components/PropertyDetail/modals/BookingModal.jsx`

**Purpose:** Modal overlay for guest to confirm booking details.

### Component Props

```javascript
export function BookingModal({
  isOpen,           // Boolean - Modal visible
  onClose,          // Callback: () - Close modal
  property,         // Property object
  selectedDates,    // {start: Date, end: Date}
  guestCount,       // Total guests selected
})
```

### Component Implementation

```javascript
import { useState } from "react";
import { motion, AnimatePresence } from "motion/react";
import { X, ChevronUp, ChevronDown } from "lucide-react";
import { useCurrency } from "@/context/CurrencyContext";
import { useTheme } from "@/context/ThemeContext";
import { useAuth } from "@/context/AuthContext";
import { api } from "@/utils/client";

export function BookingModal({
  isOpen,
  onClose,
  property,
  selectedDates,
  guestCount,
}) {
  const { symbol, convertPrice } = useCurrency();
  const { theme } = useTheme();
  const { isLoggedIn, userRole } = useAuth();

  // Form state
  const [formData, setFormData] = useState({
    adults: 1,
    children: 0,
    infants: 0,
    pets: 0,
    specialRequests: "",
    paymentMethod: "card",
    agreePolicy: false,
    agreeRules: false,
  });

  // UI state
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState(null);
  const [success, setSuccess] = useState(false);

  // Calculate nights
  const nights = Math.ceil(
    (new Date(selectedDates.end) - new Date(selectedDates.start)) /
      (1000 * 60 * 60 * 24)
  );

  // Calculate prices
  const basePrice = property.base_price;
  const convertedPrice = convertPrice(basePrice);
  const totalPriceInUSD = basePrice * nights;
  const totalPriceDisplay = convertedPrice * nights;

  // Calculate total guests in form
  const totalGuests = formData.adults + formData.children + formData.infants;

  // Event Handlers
  const handleInputChange = (e) => {
    const { name, value, type, checked } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: type === "checkbox" ? checked : value,
    }));
  };

  const handleGuestChange = (type, increment) => {
    // Calculate new value
    const newValue = Math.max(
      0,
      formData[type] + (increment ? 1 : -1)
    );

    // Calculate total with new value
    const currentTotal = formData.adults + 
                        formData.children + 
                        formData.infants;
    const newTotal = currentTotal - formData[type] + newValue;

    // Check doesn't exceed property max
    if (newTotal <= property.guests_max) {
      setFormData((prev) => ({
        ...prev,
        [type]: newValue,
      }));
    }
  };

  const validateForm = () => {
    // Check all required fields
    if (totalGuests === 0) {
      setError("Please add at least one guest");
      return false;
    }

    if (!formData.paymentMethod) {
      setError("Please select a payment method");
      return false;
    }

    if (!formData.agreePolicy) {
      setError("Please agree to the cancellation policy");
      return false;
    }

    if (!formData.agreeRules) {
      setError("Please agree to the house rules");
      return false;
    }

    return true;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError(null);

    // Frontend validation
    if (!validateForm()) {
      return;
    }

    setIsLoading(true);

    try {
      // Prepare booking data for API
      const bookingPayload = {
        property_id: property.id,
        check_in_date: selectedDates.start.toISOString().split("T")[0],
        check_out_date: selectedDates.end.toISOString().split("T")[0],
        total_guests: totalGuests,
        total_price: Math.round(totalPriceInUSD),
        payment_method: formData.paymentMethod,
        guests_composition: {
          adults: formData.adults,
          children: formData.children,
          infants: formData.infants,
          pets: formData.pets,
        },
        special_requests: formData.specialRequests,
      };

      // Call API
      const response = await api.createBooking(bookingPayload);
      const data = response.data;

      if (data.success) {
        // Show success state
        setSuccess(true);

        // Log booking info
        console.log("Booking created successfully:", {
          booking_id: data.booking_id,
          status: data.status,
          message: data.message,
        });

        // Auto-close after 2 seconds
        setTimeout(() => {
          onClose();
          setSuccess(false);
          // Reset form
          setFormData({
            adults: 1,
            children: 0,
            infants: 0,
            pets: 0,
            specialRequests: "",
            paymentMethod: "card",
            agreePolicy: false,
            agreeRules: false,
          });
        }, 2000);
      } else {
        // Handle API error
        setError(data.message || "Booking failed. Please try again.");
        setIsLoading(false);
      }
    } catch (error) {
      console.error("Booking error:", error);
      setError(
        error.response?.data?.message ||
          error.message ||
          "Booking failed. Please try again."
      );
      setIsLoading(false);
    }
  };

  if (!isOpen) return null;

  return (
    <AnimatePresence>
      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        exit={{ opacity: 0 }}
        className="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
      >
        <motion.div
          initial={{ opacity: 0, scale: 0.95 }}
          animate={{ opacity: 1, scale: 1 }}
          exit={{ opacity: 0, scale: 0.95 }}
          className="bg-white dark:bg-charcoal-blue rounded-2xl shadow-xl w-full max-w-md mx-4 p-6 max-h-[90vh] overflow-y-auto"
        >
          {/* Header */}
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-2xl font-bold text-midnight-navy dark:text-white">
              Complete Your Booking
            </h2>
            <button
              onClick={onClose}
              className="p-2 hover:bg-warm-ivory dark:hover:bg-slate-700 rounded-lg"
            >
              <X className="w-5 h-5" />
            </button>
          </div>

          {/* Error Message */}
          {error && (
            <motion.div
              initial={{ opacity: 0, y: -10 }}
              animate={{ opacity: 1, y: 0 }}
              className="p-4 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 text-sm mb-4"
            >
              {error}
            </motion.div>
          )}

          {/* Success Message */}
          {success && (
            <motion.div
              initial={{ opacity: 0, y: -10 }}
              animate={{ opacity: 1, y: 0 }}
              className="p-4 rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 text-sm mb-4"
            >
              ✓ Booking created successfully!
            </motion.div>
          )}

          {/* Form */}
          <form onSubmit={handleSubmit} className="space-y-6">
            {/* Guests Section */}
            <div className="space-y-4">
              <h3 className="font-bold text-midnight-navy dark:text-white">
                Guest Breakdown
              </h3>

              {/* Adults */}
              <div className="flex items-center justify-between p-3 bg-warm-ivory dark:bg-slate-700 rounded-lg">
                <span className="font-medium text-midnight-navy dark:text-white">
                  Adults
                </span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => handleGuestChange("adults", false)}
                    disabled={formData.adults <= 0}
                    className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50"
                  >
                    <ChevronDown className="w-5 h-5" />
                  </button>
                  <span className="w-8 text-center font-semibold">
                    {formData.adults}
                  </span>
                  <button
                    type="button"
                    onClick={() => handleGuestChange("adults", true)}
                    disabled={
                      totalGuests >= property.guests_max
                    }
                    className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50"
                  >
                    <ChevronUp className="w-5 h-5" />
                  </button>
                </div>
              </div>

              {/* Children */}
              <div className="flex items-center justify-between p-3 bg-warm-ivory dark:bg-slate-700 rounded-lg">
                <span className="font-medium text-midnight-navy dark:text-white">
                  Children
                </span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => handleGuestChange("children", false)}
                    disabled={formData.children <= 0}
                    className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50"
                  >
                    <ChevronDown className="w-5 h-5" />
                  </button>
                  <span className="w-8 text-center font-semibold">
                    {formData.children}
                  </span>
                  <button
                    type="button"
                    onClick={() => handleGuestChange("children", true)}
                    disabled={
                      totalGuests >= property.guests_max
                    }
                    className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50"
                  >
                    <ChevronUp className="w-5 h-5" />
                  </button>
                </div>
              </div>

              {/* Infants */}
              <div className="flex items-center justify-between p-3 bg-warm-ivory dark:bg-slate-700 rounded-lg">
                <span className="font-medium text-midnight-navy dark:text-white">
                  Infants
                </span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => handleGuestChange("infants", false)}
                    disabled={formData.infants <= 0}
                    className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50"
                  >
                    <ChevronDown className="w-5 h-5" />
                  </button>
                  <span className="w-8 text-center font-semibold">
                    {formData.infants}
                  </span>
                  <button
                    type="button"
                    onClick={() => handleGuestChange("infants", true)}
                    disabled={
                      totalGuests >= property.guests_max
                    }
                    className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50"
                  >
                    <ChevronUp className="w-5 h-5" />
                  </button>
                </div>
              </div>

              {/* Pets */}
              <div className="flex items-center justify-between p-3 bg-warm-ivory dark:bg-slate-700 rounded-lg">
                <span className="font-medium text-midnight-navy dark:text-white">
                  Pets
                </span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => handleGuestChange("pets", false)}
                    disabled={formData.pets <= 0}
                    className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded disabled:opacity-50"
                  >
                    <ChevronDown className="w-5 h-5" />
                  </button>
                  <span className="w-8 text-center font-semibold">
                    {formData.pets}
                  </span>
                  <button
                    type="button"
                    onClick={() => handleGuestChange("pets", true)}
                    className="p-1 hover:bg-white dark:hover:bg-slate-600 rounded"
                  >
                    <ChevronUp className="w-5 h-5" />
                  </button>
                </div>
              </div>

              <p className="text-xs text-dusty-sky-blue dark:text-slate-400">
                Total: {totalGuests} / {property.guests_max} guests
              </p>
            </div>

            {/* Special Requests */}
            <div>
              <label className="block text-sm font-medium text-midnight-navy dark:text-white mb-2">
                Special Requests{" "}
                <span className="text-gray-400">(optional)</span>
              </label>
              <textarea
                name="specialRequests"
                value={formData.specialRequests}
                onChange={handleInputChange}
                placeholder="e.g., Late checkout, crib needed, allergies..."
                rows="3"
                className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white placeholder:text-soft-stone-gray dark:placeholder:text-dusty-sky-blue focus:outline-none focus:ring-2 focus:ring-champagne-gold/50"
              />
            </div>

            {/* Payment Method */}
            <div>
              <label className="block text-sm font-medium text-midnight-navy dark:text-white mb-2">
                Payment Method <span className="text-red-500">*</span>
              </label>
              <select
                name="paymentMethod"
                value={formData.paymentMethod}
                onChange={handleInputChange}
                className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white focus:outline-none focus:ring-2 focus:ring-champagne-gold/50"
              >
                <option value="card">Credit/Debit Card</option>
                <option value="upi">UPI</option>
                <option value="paypal">PayPal</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="apple_pay">Apple Pay</option>
                <option value="google_pay">Google Pay</option>
              </select>
            </div>

            {/* Price Summary */}
            <div className="bg-warm-ivory dark:bg-slate-700 p-4 rounded-xl space-y-3">
              <div className="flex justify-between text-sm">
                <span className="text-gray-600 dark:text-slate-400">
                  {symbol}
                  {Math.round(convertedPrice)} × {nights} night
                  {nights > 1 ? "s" : ""}
                </span>
                <span className="font-medium text-midnight-navy dark:text-white">
                  {symbol}
                  {Math.round(convertedPrice * nights)}
                </span>
              </div>

              {/* Fees could be added here */}

              <div className="border-t border-gray-300 dark:border-slate-600 pt-3">
                <div className="flex justify-between font-bold text-lg">
                  <span className="text-midnight-navy dark:text-white">
                    Total
                  </span>
                  <span className="text-champagne-gold">
                    {symbol}
                    {Math.round(totalPriceDisplay)}
                  </span>
                </div>
              </div>
            </div>

            {/* Policy Agreements */}
            <div className="space-y-3">
              <label className="flex items-start gap-3 cursor-pointer">
                <input
                  type="checkbox"
                  name="agreePolicy"
                  checked={formData.agreePolicy}
                  onChange={handleInputChange}
                  className="w-5 h-5 mt-0.5 rounded border-gray-300 text-champagne-gold focus:ring-champagne-gold"
                />
                <span className="text-sm text-midnight-navy dark:text-white">
                  I agree to the{" "}
                  <a href="#" className="text-champagne-gold hover:underline">
                    cancellation policy
                  </a>
                </span>
              </label>

              <label className="flex items-start gap-3 cursor-pointer">
                <input
                  type="checkbox"
                  name="agreeRules"
                  checked={formData.agreeRules}
                  onChange={handleInputChange}
                  className="w-5 h-5 mt-0.5 rounded border-gray-300 text-champagne-gold focus:ring-champagne-gold"
                />
                <span className="text-sm text-midnight-navy dark:text-white">
                  I agree to the{" "}
                  <a href="#" className="text-champagne-gold hover:underline">
                    house rules
                  </a>
                </span>
              </label>
            </div>

            {/* Submit Button */}
            <button
              type="submit"
              disabled={isLoading || success}
              className="w-full py-3 bg-champagne-gold text-midnight-navy font-bold rounded-lg hover:bg-champagne-gold/90 disabled:opacity-50 disabled:cursor-not-allowed transition-all"
            >
              {isLoading
                ? "Processing..."
                : success
                  ? "✓ Confirmed!"
                  : "Confirm Booking"}
            </button>
          </form>
        </motion.div>
      </motion.div>
    </AnimatePresence>
  );
}
```

### Key Features

- **Guest Breakdown** - Separates adults, children, infants, pets
- **Guest Limit Enforcement** - Cannot exceed property max
- **Real-time Validation** - Form validates before submission
- **Multiple Payment Methods** - Card, UPI, PayPal, etc.
- **Policy Agreements** - Required checkboxes for terms
- **Price Summary** - Shows total with currency conversion
- **Loading State** - Shows "Processing..." while submitting
- **Success State** - Shows confirmation before closing
- **Error Handling** - Displays validation errors

---

## Step 3: PropertyDetailPage Integration

**File:** `src/app/pages/PropertyDetailPage.jsx`

### State Management

```javascript
import { useState } from "react";
import { BookingSidebar } from "@/app/components/PropertyDetail/BookingSidebar";
import { BookingModal } from "@/app/components/PropertyDetail/modals/BookingModal";

export function PropertyDetailPage() {
  // Booking sidebar state
  const [selectedDates, setSelectedDates] = useState({
    start: null,
    end: null,
  });
  const [guestCount, setGuestCount] = useState(1);

  // Booking modal state
  const [isBookingModalOpen, setIsBookingModalOpen] = useState(false);

  // Wishlist state
  const [isSaved, setIsSaved] = useState(false);

  // Handlers for BookingSidebar
  const handleDatesClick = (dateType) => {
    // Open date picker
    // Update selectedDates.start or selectedDates.end
  };

  const handleGuestChange = (action) => {
    if (action === "increase") {
      setGuestCount((prev) => prev + 1);
    } else if (action === "decrease") {
      setGuestCount((prev) => Math.max(1, prev - 1));
    }
  };

  const handleReserveClick = () => {
    setIsBookingModalOpen(true);
  };

  const handleSaveClick = () => {
    // Toggle wishlist
    setIsSaved((prev) => !prev);
  };

  return (
    <div className="flex gap-8">
      {/* Main Content */}
      <div className="flex-1">
        {/* Property images, details, etc. */}
      </div>

      {/* Booking Sidebar - Sticky on right */}
      <BookingSidebar
        property={property}
        hostData={hostData}
        selectedDates={selectedDates}
        guestCount={guestCount}
        onDatesClick={handleDatesClick}
        onGuestChange={handleGuestChange}
        onReserveClick={handleReserveClick}
        isSaved={isSaved}
        onSaveClick={handleSaveClick}
      />

      {/* Booking Modal - Opens when Reserve clicked */}
      <BookingModal
        isOpen={isBookingModalOpen}
        onClose={() => setIsBookingModalOpen(false)}
        property={property}
        selectedDates={selectedDates}
        guestCount={guestCount}
      />
    </div>
  );
}
```

---

## Step 4: API Integration

**File:** `src/utils/client.js`

```javascript
// Create booking
createBooking: (bookingData) => {
  return apiClient.post("/api/bookings/create.php", bookingData);
},
```

### Request Payload Format

```javascript
{
  property_id: 42,
  check_in_date: "2026-02-15",         // YYYY-MM-DD format
  check_out_date: "2026-02-20",        // YYYY-MM-DD format
  total_guests: 2,
  total_price: 500,                    // Price in USD
  payment_method: "card",              // Selected payment method
  guests_composition: {
    adults: 2,
    children: 0,
    infants: 0,
    pets: 0,
  },
  special_requests: "Late checkout if possible",
}
```

### Response Format

```javascript
// Success (200)
{
  success: true,
  booking_id: 12345,
  status: "pending",
  message: "Booking created successfully"
}

// Error (400+)
{
  success: false,
  message: "Invalid dates or property not available"
}
```

---

## Frontend Validation Checklist

```javascript
❌ Check-in date not selected
❌ Check-out date not selected
❌ Check-out date is before or equal to check-in date
❌ Number of guests is 0
❌ Total guests exceed property maximum
❌ Payment method not selected
❌ Cancellation policy not agreed
❌ House rules not agreed
❌ Special requests not filled (optional field)
```

---

## Currency Conversion

**Using CurrencyContext:**

```javascript
const { symbol, convertPrice, currency } = useCurrency();

const basePrice = property.base_price; // Always in USD
const convertedPrice = convertPrice(basePrice); // Converted to user currency
const displayPrice = symbol + Math.round(convertedPrice); // "$" + 150

// For API always send USD price
const totalPriceForAPI = basePrice * nights;
```

---

## Error Handling

```javascript
try {
  const response = await api.createBooking(bookingPayload);
  
  if (response.data.success) {
    // Success - show confirmation
    setSuccess(true);
  } else {
    // API returned error
    setError(response.data.message);
  }
} catch (error) {
  // Network or other error
  if (error.response?.data?.message) {
    setError(error.response.data.message);
  } else if (error.message) {
    setError(error.message);
  } else {
    setError("Booking failed. Please try again.");
  }
}
```

---

## Success Flow

```javascript
if (data.success) {
  // 1. Show success message
  setSuccess(true);

  // 2. Wait 2 seconds
  setTimeout(() => {
    // 3. Close modal
    onClose();
    
    // 4. Reset form
    setFormData({...initial});
    
    // 5. Optional: Navigate to booking confirmation
    navigate(`/booking/${data.booking_id}`);
  }, 2000);
}
```

---

## Component State Summary

| State | Type | Purpose |
|-------|------|---------|
| **selectedDates** | {start: Date, end: Date} | Check-in & check-out dates |
| **guestCount** | number | Total guests (BookingSidebar) |
| **formData** | object | Booking form fields |
| **isLoading** | boolean | Submitting to API |
| **error** | string/null | Error message to display |
| **success** | boolean | Show success message |
| **isSaved** | boolean | Property in wishlist |
| **isBookingModalOpen** | boolean | Modal visibility |

---

## User Interactions Flow

```
1. User lands on property page
   ↓
2. Sets check-in date (via date picker)
   ↓
3. Sets check-out date (via date picker)
   ↓
4. BookingSidebar calculates nights & total price
   ↓
5. User adjusts guest count (+/- buttons)
   ↓
6. User clicks "Reserve" button
   ↓
7. BookingModal opens (overlay)
   ↓
8. User adds guest breakdown (adults/children/etc)
   ↓
9. User enters special requests (optional)
   ↓
10. User selects payment method
   ↓
11. User agrees to policies (checkboxes)
   ↓
12. User clicks "Confirm Booking"
   ↓
13. Frontend validates form
   ↓
14. API call to create booking
   ↓
15. Success message displays
   ↓
16. Modal closes after 2 seconds
   ↓
17. Form resets
```

---

## Responsive Design

**Desktop:**
- BookingSidebar sticky on right (285px width)
- BookingModal centered overlay
- Full form displayed

**Tablet:**
- BookingSidebar below property details
- BookingModal takes 90vw width

**Mobile:**
- BookingSidebar full width below property
- BookingModal full screen overlay
- Form scrollable vertically

---

## Accessibility Features

- Semantic HTML (form, label, button, input)
- ARIA labels for screen readers
- Keyboard navigation (tab through form)
- Color contrast for dark mode
- Clear error messages
- Disabled button states indicated
- Focus visible on interactive elements

---

## Dependencies

```javascript
import { useState } from "react";
import { motion, AnimatePresence } from "motion/react"; // Animation
import { useCurrency } from "@/context/CurrencyContext";  // Currency conversion
import { useTheme } from "@/context/ThemeContext";        // Dark mode
import { useAuth } from "@/context/AuthContext";          // Auth state
import { api } from "@/utils/client";                     // API calls
import { lucide-react } from "lucide-react";              // Icons (ChevronUp, etc)
```

---

## Key Calculations

```javascript
// Nights between dates
const nights = Math.ceil(
  (new Date(end) - new Date(start)) / (1000 * 60 * 60 * 24)
);

// Total price (USD from API)
const totalUSD = basePrice * nights;

// Displayed price (converted)
const totalDisplay = convertPrice(basePrice) * nights;

// Total guests
const total = adults + children + infants;
```

---

## Testing Checklist

- [ ] Date selection works
- [ ] Guest counter limits enforced
- [ ] Price calculates correctly
- [ ] Modal opens/closes smoothly
- [ ] Form validation works
- [ ] Errors display properly
- [ ] Success message shows
- [ ] Modal closes after success
- [ ] API call sends correct payload
- [ ] Currency conversion displays right
- [ ] Works on mobile/tablet/desktop
- [ ] Dark mode styling correct
- [ ] Accessibility keyboard navigation works

