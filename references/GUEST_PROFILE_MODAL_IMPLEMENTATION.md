# Guest Profile Modal - Frontend Implementation

## Overview

The Guest Profile Modal allows guests to view and update their personal profile information including name, phone, address, city, PIN code, country, and bio. Accessible from the navbar through the profile menu.

---

## Visual Flow Diagram

```
┌──────────────────────────────────┐
│  Guest clicks profile icon       │
│  in navbar                       │
└────────────────┬─────────────────┘
                 ↓
        Profile menu dropdown:
        - "My Profile" option
        - "Settings" option
        - "Logout" option
                 ↓
    Guest clicks "My Profile"
                 ↓
┌──────────────────────────────────────────┐
│  ProfileModal Opens (Overlay)            │
├──────────────────────────────────────────┤
│ Header: "My Profile"                    │
│ Subtext: "Manage your account details"  │
├──────────────────────────────────────────┤
│  FORM FIELDS:                            │
│  - Full Name (editable)                 │
│  - Email (read-only)                    │
│  - Phone Number (editable)              │
│  - Address (editable textarea)          │
│  - City (editable)                      │
│  - Pin Code (editable)                  │
│  - Country (editable)                   │
│  - Bio (editable textarea)              │
│                                          │
│  Buttons:                                │
│  - Cancel                               │
│  - Save Changes                         │
└──────────────────────────────────────────┘
                 ↓
          Guest edits fields
                 ↓
      Guest clicks "Save Changes"
                 ↓
      Frontend validation
                 ↓
      POST to /api/auth/update-guest-details.php
                 ↓
┌──────────────────────────────────┐
│  ✅ SUCCESS MESSAGE SHOWS       │
│  "Profile updated successfully" │
│  Auto-dismisses after 3 seconds │
└──────────────────────────────────┘
```

---

## Component Architecture

```
Navbar
├── Profile Menu Button (User Icon)
│   └── Dropdown Menu
│       ├── My Profile → Opens ProfileModal
│       ├── Settings
│       └── Logout
│
└── ProfileModal
    ├── Header (My Profile)
    ├── Form Fields
    │   ├── Full Name Input
    │   ├── Email Display (read-only)
    │   ├── Phone Input
    │   ├── Address Textarea
    │   ├── City Input
    │   ├── Pin Code Input
    │   ├── Country Input
    │   └── Bio Textarea
    ├── Messages
    │   ├── Error Message
    │   └── Success Message
    └── Action Buttons
        ├── Cancel
        └── Save Changes
```

---

## Step 1: ProfileModal Component

**File:** `src/app/components/modals/ProfileModal.jsx`

**Purpose:** Modal overlay for viewing and editing guest profile information.

### Component Props

```javascript
export function ProfileModal({
  isOpen,    // Boolean - Modal visible
  onClose,   // Callback: () - Close modal
})
```

### State Management

```javascript
import { useState, useEffect } from "react";
import { motion, AnimatePresence } from "motion/react";
import { X, User as UserIcon, Mail, Phone, MapPin } from "lucide-react";
import { api } from "@/utils/client";
import { useAuth } from "@/context/AuthContext";

export function ProfileModal({ isOpen, onClose }) {
  const { user } = useAuth();

  // Form state
  const [formData, setFormData] = useState({
    full_name: "",
    email: "",
    phone: "",
    address: "",
    city: "",
    pin_code: "",
    country: "",
    bio: "",
  });

  // UI state
  const [profileData, setProfileData] = useState(null);
  const [isLoading, setIsLoading] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState(null);
  const [success, setSuccess] = useState(false);

  // Fetch profile data when modal opens
  useEffect(() => {
    const userId = user?.id || user?.user_id;
    if (isOpen && userId) {
      fetchProfile(userId);
    }
  }, [isOpen, user?.id, user?.user_id]);

  const fetchProfile = async (userId) => {
    try {
      setIsLoading(true);
      setError(null);
      const response = await api.getUserProfile(userId);

      if (response.data.success) {
        const data = response.data.data;
        setProfileData(data);
        // Populate form with fetched data
        setFormData({
          full_name: data.full_name || "",
          email: data.email || "",
          phone: data.phone || "",
          address: data.address || "",
          city: data.city || "",
          pin_code: data.pin_code || "",
          country: data.country || "",
          bio: data.bio || "",
        });
      }
    } catch (err) {
      console.error("Error fetching profile:", err);
      setError("Failed to load profile data");
    } finally {
      setIsLoading(false);
    }
  };

  const handleInputChange = (e) => {
    const { name, value } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: value,
    }));
    // Clear error when user starts typing
    setError(null);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      setIsSubmitting(true);
      setError(null);

      // Validate required fields
      if (!formData.full_name.trim()) {
        setError("Full name is required");
        setIsSubmitting(false);
        return;
      }

      const userId = user?.id || user?.user_id;
      const response = await api.updateGuestDetails({
        user_id: userId,
        full_name: formData.full_name,
        phone: formData.phone,
        address: formData.address,
        city: formData.city,
        pin_code: formData.pin_code,
        country: formData.country,
        bio: formData.bio,
      });

      if (response.data.success) {
        setSuccess(true);
        // Update local profile data
        setProfileData({
          ...profileData,
          ...formData,
        });
        // Auto-hide success message after 3 seconds
        setTimeout(() => {
          setSuccess(false);
        }, 3000);
      } else {
        setError(response.data.message || "Failed to update profile");
      }
    } catch (err) {
      console.error("Error updating profile:", err);
      setError(err.response?.data?.message || "Failed to update profile");
    } finally {
      setIsSubmitting(false);
    }
  };

  if (!isOpen) return null;

  const userId = user?.id || user?.user_id;

  // Error state if user ID not available
  if (!userId) {
    return (
      <AnimatePresence>
        {isOpen && (
          <>
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              onClick={onClose}
              className="fixed inset-0 bg-black/40 backdrop-blur-sm z-40"
            />
            <motion.div
              initial={{ opacity: 0, scale: 0.95, y: 20 }}
              animate={{ opacity: 1, scale: 1, y: 0 }}
              exit={{ opacity: 0, scale: 0.95, y: 20 }}
              className="fixed inset-0 flex items-center justify-center z-50 px-4 py-4 md:py-0"
            >
              <div className="w-full max-w-2xl bg-white dark:bg-slate-800 rounded-3xl shadow-2xl p-8">
                <div className="flex items-center justify-between mb-4">
                  <h2 className="text-xl font-bold text-midnight-navy dark:text-white">
                    Error Loading Profile
                  </h2>
                  <button
                    onClick={onClose}
                    className="p-2 hover:bg-warm-ivory dark:hover:bg-slate-700 rounded-full"
                  >
                    <X className="w-5 h-5" />
                  </button>
                </div>
                <p className="text-soft-stone-gray dark:text-dusty-sky-blue mb-6">
                  User ID not available. Please try logging in again.
                </p>
                <button
                  onClick={onClose}
                  className="w-full px-4 py-3 rounded-lg bg-champagne-gold text-midnight-navy hover:bg-champagne-gold/90 font-semibold"
                >
                  Close
                </button>
              </div>
            </motion.div>
          </>
        )}
      </AnimatePresence>
    );
  }

  return (
    <AnimatePresence>
      {isOpen && (
        <>
          {/* Backdrop - Click to close */}
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={onClose}
            className="fixed inset-0 bg-black/40 backdrop-blur-sm z-40"
          />

          {/* Modal */}
          <motion.div
            initial={{ opacity: 0, scale: 0.95, y: 20 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 20 }}
            transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
            className="fixed inset-0 flex items-center justify-center z-50 px-4 py-4 md:py-6 top-20"
          >
            <div className="w-full max-w-2xl max-h-[calc(100vh-120px)] bg-white dark:bg-slate-800 rounded-3xl shadow-2xl overflow-hidden flex flex-col">
              {/* Header Section */}
              <div className="relative h-24 bg-gradient-to-r from-midnight-navy dark:from-slate-700 via-deep-navy dark:via-slate-700 to-midnight-navy dark:to-slate-700 px-6 py-6 flex items-center justify-between">
                <div className="flex items-center gap-3">
                  <div className="w-12 h-12 rounded-full bg-champagne-gold/20 flex items-center justify-center">
                    <UserIcon className="w-6 h-6 text-champagne-gold" />
                  </div>
                  <div>
                    <h2 className="text-white font-bold text-lg">My Profile</h2>
                    <p className="text-white/60 text-xs">
                      Manage your account details
                    </p>
                  </div>
                </div>
                <button
                  onClick={onClose}
                  className="p-2 hover:bg-white/10 rounded-full transition-colors"
                >
                  <X className="w-5 h-5 text-white" />
                </button>
              </div>

              {/* Content - Scrollable Form */}
              <div className="flex-1 overflow-y-auto">
                <div className="p-6 md:p-8">
                  {isLoading ? (
                    // Loading state
                    <div className="flex items-center justify-center py-12">
                      <div className="animate-spin">
                        <div className="w-8 h-8 border-4 border-champagne-gold/20 border-t-champagne-gold rounded-full" />
                      </div>
                    </div>
                  ) : (
                    <form onSubmit={handleSubmit} className="space-y-6">
                      {/* Full Name Field */}
                      <div>
                        <label className="block text-sm font-semibold text-midnight-navy dark:text-white mb-2">
                          <div className="flex items-center gap-2 mb-1">
                            <UserIcon className="w-4 h-4 text-champagne-gold" />
                            Full Name
                          </div>
                        </label>
                        <input
                          type="text"
                          name="full_name"
                          value={formData.full_name}
                          onChange={handleInputChange}
                          placeholder="Enter your full name"
                          className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white placeholder-soft-stone-gray dark:placeholder-dusty-sky-blue focus:outline-none focus:ring-2 focus:ring-champagne-gold/50 transition-all"
                        />
                      </div>

                      {/* Email Field (Read-only) */}
                      <div>
                        <label className="block text-sm font-semibold text-midnight-navy dark:text-white mb-2">
                          <div className="flex items-center gap-2 mb-1">
                            <Mail className="w-4 h-4 text-champagne-gold" />
                            Email (Identity Anchor)
                          </div>
                        </label>
                        <input
                          type="email"
                          value={formData.email}
                          disabled
                          className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-warm-ivory/50 dark:bg-slate-600/50 text-midnight-navy dark:text-white/60 focus:outline-none cursor-not-allowed"
                        />
                        <p className="text-xs text-soft-stone-gray dark:text-dusty-sky-blue mt-1">
                          Email cannot be changed
                        </p>
                      </div>

                      {/* Phone Number Field */}
                      <div>
                        <label className="block text-sm font-semibold text-midnight-navy dark:text-white mb-2">
                          <div className="flex items-center gap-2 mb-1">
                            <Phone className="w-4 h-4 text-champagne-gold" />
                            Phone Number
                          </div>
                        </label>
                        <input
                          type="tel"
                          name="phone"
                          value={formData.phone}
                          onChange={handleInputChange}
                          placeholder="Enter your phone number"
                          className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white placeholder-soft-stone-gray dark:placeholder-dusty-sky-blue focus:outline-none focus:ring-2 focus:ring-champagne-gold/50 transition-all"
                        />
                      </div>

                      {/* Address Field */}
                      <div>
                        <label className="block text-sm font-semibold text-midnight-navy dark:text-white mb-2">
                          <div className="flex items-center gap-2 mb-1">
                            <MapPin className="w-4 h-4 text-champagne-gold" />
                            Address
                          </div>
                        </label>
                        <textarea
                          name="address"
                          value={formData.address}
                          onChange={handleInputChange}
                          placeholder="Enter your address"
                          rows="3"
                          className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white placeholder-soft-stone-gray dark:placeholder-dusty-sky-blue focus:outline-none focus:ring-2 focus:ring-champagne-gold/50 transition-all resize-none"
                        />
                      </div>

                      {/* City Field */}
                      <div>
                        <label className="block text-sm font-semibold text-midnight-navy dark:text-white mb-2">
                          City
                        </label>
                        <input
                          type="text"
                          name="city"
                          value={formData.city}
                          onChange={handleInputChange}
                          placeholder="Enter your city"
                          className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white placeholder-soft-stone-gray dark:placeholder-dusty-sky-blue focus:outline-none focus:ring-2 focus:ring-champagne-gold/50 transition-all"
                        />
                      </div>

                      {/* Pin Code Field */}
                      <div>
                        <label className="block text-sm font-semibold text-midnight-navy dark:text-white mb-2">
                          Pin Code
                        </label>
                        <input
                          type="text"
                          name="pin_code"
                          value={formData.pin_code}
                          onChange={handleInputChange}
                          placeholder="Enter your pin code"
                          className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white placeholder-soft-stone-gray dark:placeholder-dusty-sky-blue focus:outline-none focus:ring-2 focus:ring-champagne-gold/50 transition-all"
                        />
                      </div>

                      {/* Country Field */}
                      <div>
                        <label className="block text-sm font-semibold text-midnight-navy dark:text-white mb-2">
                          Country
                        </label>
                        <input
                          type="text"
                          name="country"
                          value={formData.country}
                          onChange={handleInputChange}
                          placeholder="Enter your country"
                          className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white placeholder-soft-stone-gray dark:placeholder-dusty-sky-blue focus:outline-none focus:ring-2 focus:ring-champagne-gold/50 transition-all"
                        />
                      </div>

                      {/* Bio Field */}
                      <div>
                        <label className="block text-sm font-semibold text-midnight-navy dark:text-white mb-2">
                          Bio
                        </label>
                        <textarea
                          name="bio"
                          value={formData.bio}
                          onChange={handleInputChange}
                          placeholder="Tell us about yourself"
                          rows="3"
                          className="w-full px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 bg-white dark:bg-slate-700 text-midnight-navy dark:text-white placeholder-soft-stone-gray dark:placeholder-dusty-sky-blue focus:outline-none focus:ring-2 focus:ring-champagne-gold/50 transition-all resize-none"
                        />
                      </div>

                      {/* Error Message */}
                      {error && (
                        <motion.div
                          initial={{ opacity: 0, y: -10 }}
                          animate={{ opacity: 1, y: 0 }}
                          className="p-4 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800"
                        >
                          <p className="text-sm text-red-700 dark:text-red-400">
                            {error}
                          </p>
                        </motion.div>
                      )}

                      {/* Success Message */}
                      {success && (
                        <motion.div
                          initial={{ opacity: 0, y: -10 }}
                          animate={{ opacity: 1, y: 0 }}
                          className="p-4 rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800"
                        >
                          <p className="text-sm text-green-700 dark:text-green-400">
                            ✓ Profile updated successfully!
                          </p>
                        </motion.div>
                      )}

                      {/* Action Buttons */}
                      <div className="flex gap-3 pt-4 border-t border-soft-stone-gray/20 dark:border-dusty-sky-blue/20">
                        {/* Cancel Button */}
                        <button
                          type="button"
                          onClick={onClose}
                          className="flex-1 px-4 py-3 rounded-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 text-midnight-navy dark:text-white hover:bg-warm-ivory dark:hover:bg-slate-700 transition-colors font-semibold"
                        >
                          Cancel
                        </button>

                        {/* Save Changes Button */}
                        <button
                          type="submit"
                          disabled={isSubmitting}
                          className="flex-1 px-4 py-3 rounded-lg bg-champagne-gold text-midnight-navy hover:bg-champagne-gold/90 disabled:opacity-50 disabled:cursor-not-allowed transition-all font-semibold flex items-center justify-center gap-2"
                        >
                          {isSubmitting ? (
                            <>
                              <div className="w-4 h-4 border-2 border-midnight-navy/20 border-t-midnight-navy rounded-full animate-spin" />
                              Saving...
                            </>
                          ) : (
                            "Save Changes"
                          )}
                        </button>
                      </div>
                    </form>
                  )}
                </div>
              </div>
            </div>
          </motion.div>
        </>
      )}
    </AnimatePresence>
  );
}
```

---

## Step 2: API Integration

**File:** `src/utils/client.js`

```javascript
// Get user profile
getUserProfile: (userId) => {
  return apiClient.get(`/api/auth/get-profile.php?id=${userId}&guest=true`);
},

// Update guest profile details
updateGuestDetails: (guestData) => {
  return apiClient.post("api/auth/update-guest-details.php", guestData);
},
```

### Request Payload Format

**Update Guest Details:**

```javascript
{
  user_id: 42,
  full_name: "John Doe",
  phone: "+1-555-0123",
  address: "123 Main St, Apt 4B",
  city: "New York",
  pin_code: "10001",
  country: "United States",
  bio: "Love traveling and exploring new places!"
}
```

### Response Format

**Get Profile Response:**

```javascript
{
  success: true,
  data: {
    id: 42,
    full_name: "John Doe",
    email: "john@example.com",
    phone: "+1-555-0123",
    address: "123 Main St, Apt 4B",
    city: "New York",
    pin_code: "10001",
    country: "United States",
    bio: "Love traveling and exploring new places!",
    profile_complete: true,
  }
}
```

**Update Profile Response:**

```javascript
{
  success: true,
  message: "Profile updated successfully",
  data: {
    id: 42,
    full_name: "John Doe",
    phone: "+1-555-0123",
    // ... all updated fields
  }
}
```

---

## Step 3: Navbar Integration

**File:** `src/app/components/Navbar.jsx`

### Navbar Component Setup

```javascript
import { useState } from "react";
import { User, LogOut, Settings } from "lucide-react";
import { ProfileModal } from "./modals/ProfileModal";
import { useAuth } from "@/context/AuthContext";

export function Navbar() {
  const [isProfileModalOpen, setIsProfileModalOpen] = useState(false);
  const [isProfileMenuOpen, setIsProfileMenuOpen] = useState(false);
  const { isLoggedIn, logout } = useAuth();

  // Close menu when clicking outside
  useEffect(() => {
    const handleClickOutside = (e) => {
      if (
        !e.target.closest("[aria-label='Account']") &&
        !e.target.closest(".profile-menu")
      ) {
        setIsProfileMenuOpen(false);
      }
    };

    if (isProfileMenuOpen) {
      document.addEventListener("click", handleClickOutside);
      return () => document.removeEventListener("click", handleClickOutside);
    }
  }, [isProfileMenuOpen]);

  return (
    <>
      {/* Profile Modal */}
      <ProfileModal
        isOpen={isProfileModalOpen}
        onClose={() => setIsProfileModalOpen(false)}
      />

      {/* Navbar content */}
      <nav>
        {/* ... other navbar content ... */}

        {/* Right side - Account Menu */}
        {isLoggedIn && (
          <div className="relative">
            {/* Profile Button */}
            <button
              onClick={() => setIsProfileMenuOpen(!isProfileMenuOpen)}
              aria-label="Account"
              className="p-2 hover:bg-warm-ivory dark:hover:bg-slate-700 rounded-full transition-colors"
            >
              <User className="w-6 h-6 text-midnight-navy dark:text-white" />
            </button>

            {/* Profile Dropdown Menu */}
            {isProfileMenuOpen && (
              <motion.div
                initial={{ opacity: 0, y: -10 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, y: -10 }}
                className="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-800 rounded-lg shadow-lg border border-soft-stone-gray/20 dark:border-dusty-sky-blue/20 overflow-hidden z-40 profile-menu"
              >
                {/* My Profile Option */}
                <button
                  onClick={() => {
                    setIsProfileModalOpen(true);
                    setIsProfileMenuOpen(false);
                  }}
                  className="w-full px-4 py-3 text-left hover:bg-warm-ivory dark:hover:bg-slate-700 transition-colors flex items-center gap-3"
                >
                  <User className="w-4 h-4 text-champagne-gold" />
                  <span>My Profile</span>
                </button>

                {/* Settings Option */}
                <button
                  onClick={() => setIsProfileMenuOpen(false)}
                  className="w-full px-4 py-3 text-left hover:bg-warm-ivory dark:hover:bg-slate-700 transition-colors flex items-center gap-3"
                >
                  <Settings className="w-4 h-4 text-champagne-gold" />
                  <span>Settings</span>
                </button>

                {/* Divider */}
                <div className="h-px bg-soft-stone-gray/20 dark:bg-dusty-sky-blue/20" />

                {/* Logout Option */}
                <button
                  onClick={() => {
                    logout();
                    setIsProfileMenuOpen(false);
                  }}
                  className="w-full px-4 py-3 text-left hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors flex items-center gap-3 text-red-600 dark:text-red-400"
                >
                  <LogOut className="w-4 h-4" />
                  <span>Logout</span>
                </button>
              </motion.div>
            )}
          </div>
        )}
      </nav>
    </>
  );
}
```

---

## Form Fields Reference

| Field | Type | Editable | Required | Max Length | Purpose |
|-------|------|----------|----------|-----------|---------|
| **Full Name** | Text Input | Yes | Yes | 255 | Primary identifier |
| **Email** | Email Display | No | No | - | Account identity (read-only) |
| **Phone Number** | Tel Input | Yes | No | 20 | Contact information |
| **Address** | Textarea | Yes | No | 500 | Mailing address |
| **City** | Text Input | Yes | No | 100 | Location detail |
| **Pin Code** | Text Input | Yes | No | 20 | Postal code |
| **Country** | Text Input | Yes | No | 100 | Country of residence |
| **Bio** | Textarea | Yes | No | 500 | Personal description |

---

## Validation Logic

```javascript
// Frontend validation
const validateForm = () => {
  // Check required fields
  if (!formData.full_name.trim()) {
    setError("Full name is required");
    return false;
  }

  // Full name should be at least 2 characters
  if (formData.full_name.trim().length < 2) {
    setError("Full name must be at least 2 characters");
    return false;
  }

  // Optional: Validate phone format if provided
  if (formData.phone && formData.phone.length < 5) {
    setError("Invalid phone number");
    return false;
  }

  return true;
};
```

---

## State Management

| State | Type | Purpose |
|-------|------|---------|
| **formData** | object | Form field values |
| **profileData** | object/null | Current profile from API |
| **isLoading** | boolean | Fetching profile data |
| **isSubmitting** | boolean | Submitting form |
| **error** | string/null | Error message |
| **success** | boolean | Show success message |

---

## Data Flow

```
User clicks profile icon
        ↓
Profile menu dropdown opens
        ↓
User clicks "My Profile"
        ↓
ProfileModal opens (isOpen = true)
        ↓
useEffect triggered → fetchProfile(userId)
        ↓
API call: getUserProfile(userId)
        ↓
Response: user profile data
        ↓
formData populated with data
        ↓
isLoading = false (form displays)
        ↓
User edits fields via handleInputChange
        ↓
User clicks "Save Changes"
        ↓
validateForm() checks required fields
        ↓
API call: updateGuestDetails(formData)
        ↓
Success response
        ↓
success = true (show confirmation)
        ↓
Auto-dismiss after 3 seconds
        ↓
formData updated with new values
```

---

## Error States

### Missing User ID

```javascript
if (!userId) {
  // Show error modal: "User ID not available"
  // User can only close the modal
}
```

### Network Error

```javascript
catch (err) {
  setError(
    err.response?.data?.message || 
    "Failed to update profile"
  );
}
```

### Validation Error

```javascript
if (!formData.full_name.trim()) {
  setError("Full name is required");
}
```

---

## Success Handling

```javascript
if (response.data.success) {
  // 1. Show success message
  setSuccess(true);

  // 2. Update local profile data
  setProfileData({
    ...profileData,
    ...formData,
  });

  // 3. Auto-dismiss after 3 seconds
  setTimeout(() => {
    setSuccess(false);
  }, 3000);
}
```

---

## Responsive Design

**Desktop:**
- Modal centered on screen
- Full width max 2xl
- Form fields in single column
- Buttons at bottom

**Tablet:**
- Modal takes 90% width
- Form scrollable if needed
- Touch-friendly input heights

**Mobile:**
- Full screen overlay
- Form scrollable vertically
- Large touch targets (py-3)
- Single column layout

---

## Dark Mode Support

All elements have dark mode variants:
- Background: `bg-white dark:bg-slate-800`
- Text: `text-midnight-navy dark:text-white`
- Borders: `border-soft-stone-gray/20 dark:border-dusty-sky-blue/20`
- Hover: `hover:bg-warm-ivory dark:hover:bg-slate-700`

---

## Accessibility Features

- Semantic HTML (form, label, input, button)
- ARIA labels for buttons
- Focus visible on all interactive elements
- Clear error messages
- Disabled state for submit button during submission
- Proper color contrast for dark mode
- Keyboard navigation support
- Tab order through form fields

---

## Dependencies

```javascript
import { useState, useEffect } from "react";
import { motion, AnimatePresence } from "motion/react";  // Animation
import { X, User, Mail, Phone, MapPin } from "lucide-react"; // Icons
import { api } from "@/utils/client";                   // API calls
import { useAuth } from "@/context/AuthContext";        // Auth context
```

---

## Performance Considerations

- Profile data fetched only when modal opens
- useEffect cleanup prevents memory leaks
- Error state clears when user starts typing
- Success message auto-dismisses to prevent UI clutter
- Form data local state for instant UI feedback
- Loading spinner prevents double-submission

---

## Testing Checklist

- [ ] Modal opens/closes smoothly
- [ ] Profile data loads correctly
- [ ] Email field is read-only (cannot edit)
- [ ] Form fields update on input changes
- [ ] Full name validation works (required)
- [ ] Submit button disabled while submitting
- [ ] Error message displays on validation failure
- [ ] Success message shows on successful update
- [ ] Success message auto-dismisses after 3s
- [ ] Error message clears when user types
- [ ] Responsive on mobile/tablet/desktop
- [ ] Dark mode styling correct
- [ ] Outside click closes dropdown menu
- [ ] All icons display correctly
- [ ] Keyboard navigation works
- [ ] Cancel button closes modal
- [ ] Form fields populate from fetched data

---

## Common Issues & Solutions

### Issue: Profile data not loading
**Solution:** Check user ID is available in AuthContext. Verify API endpoint is correct.

### Issue: Email field showing blank
**Solution:** Email field is read-only. Check API response includes email field.

### Issue: Form not submitting
**Solution:** Check full name is not empty. Verify API endpoint `update-guest-details.php` exists.

### Issue: Success message not showing
**Solution:** Verify API response has `success: true`. Check timer is set to 3000ms.

