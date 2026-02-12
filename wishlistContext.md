# Wishlist Context Integration Guide

## Overview

The wishlist system is fully implemented with **guest mode (localStorage)** support and framework for **logged-in mode (database)**. This document explains how to complete the logged-in user functionality once the AuthContext is implemented.

---

## Current Implementation Status ✅

### ✅ Completed

- **wishlistUtils.js** - localStorage helper functions
- **client.js** - API client wrapper for all wishlist endpoints
- **WishlistContext.jsx** - Global state management with both modes
- **CreateWishlistModal.jsx** - Modal to create new wishlists
- **WishlistSelectionModal.jsx** - Modal to select/create wishlist when saving property
- **SavedPropertiesModal.jsx** - Modal showing all wishlists and properties
- **Backend PHP Endpoints** - All endpoints already setup and working
- **Database Tables** - Already created (wishlists, wishlist_properties)

### ⏳ Pending - Requires AuthContext

- Login sync flow (converting guest wishlists to user wishlists)
- Automatic logout clear of user wishlists
- User-specific wishlist isolation

---

## How to Complete After Adding AuthContext

### Step 1: Create AuthContext (if not already done)

Create `src/context/AuthContext.jsx`:

```jsx
import React, { createContext, useContext, useState } from "react";

const AuthContext = createContext();

export function AuthProvider({ children }) {
  const [isLoggedIn, setIsLoggedIn] = useState(false);
  const [user, setUser] = useState(null);
  const [userRole, setUserRole] = useState(null); // 'guest' or 'host'

  return (
    <AuthContext.Provider
      value={{
        isLoggedIn,
        user,
        userRole,
        setIsLoggedIn,
        setUser,
        setUserRole,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  return useContext(AuthContext);
}
```

### Step 2: Update WishlistContext.jsx

Replace the `AUTH_PLACEHOLDER` section and add useAuth hook:

```jsx
// Add this import at the top
import { useAuth } from "./AuthContext";

// Inside WishlistProvider component, replace initializeWishlists:
export function WishlistProvider({ children }) {
  const { isLoggedIn, user, userRole } = useAuth(); // ADD THIS
  // ... existing state ...

  useEffect(() => {
    initializeWishlists();
  }, [isLoggedIn, userRole]); // ADD DEPENDENCIES

  const initializeWishlists = useCallback(async () => {
    try {
      setIsLoading(true);

      // ✅ REPLACE THIS WITH REAL AUTH CHECK
      if (isLoggedIn && userRole === "guest") {
        // Logged-in guest: Fetch from database
        setIsLoggedIn(true);
        await fetchWishlists();
      } else if (!isLoggedIn) {
        // Guest mode: Use localStorage
        setIsLoggedIn(false);
        const localLists = getLocalWishlists();

        if (localLists.length === 0) {
          const defaultWishlist = {
            id: `local_${Date.now()}`,
            list_name: "My Wishlist",
            properties: [],
            created_at: new Date().toISOString(),
          };
          setLocalWishlists([defaultWishlist]);
          setWishlists([defaultWishlist]);
        } else {
          setWishlists(localLists);
        }
      } else {
        // Host/Admin: Clear wishlists
        setIsLoggedIn(false);
        setWishlists([]);
        setLocalWishlists([]);
      }

      setHasInitialized(true);
    } catch (err) {
      console.error("Error initializing wishlists:", err);
      setError(err.message);
      setHasInitialized(true);
    } finally {
      setIsLoading(false);
    }
  }, [isLoggedIn, userRole]);
}
```

### Step 3: Add Login Sync Flow

In your **login route/page**, after successful authentication:

```jsx
import { useWishlist } from "@/context/WishlistContext";
import { useAuth } from "@/context/AuthContext";

function LoginPage() {
  const { syncLocalWishlists } = useWishlist();
  const { setIsLoggedIn, setUser } = useAuth();

  const handleLoginSuccess = async (userData) => {
    // 1. Set user as logged in
    setIsLoggedIn(true);
    setUser(userData);

    // 2. Sync wishlists: localStorage → database
    const result = await syncLocalWishlists();
    if (result.success) {
      console.log("Guest wishlists synced to database");
    } else {
      console.error("Sync failed:", result.message);
    }

    // 3. Navigate to dashboard
    navigate("/dashboard");
  };

  // ... rest of login logic
}
```

### Step 4: Add Logout Clear Flow

In your **logout function**:

```jsx
import { useWishlist } from "@/context/WishlistContext";

function useLogout() {
  const { wishlists } = useWishlist();
  const { setIsLoggedIn } = useAuth();

  const handleLogout = async () => {
    // Clear database wishlists from state
    // (They don't persist in localStorage by default)

    // Reset auth
    setIsLoggedIn(false);

    // Navigate to home
    navigate("/");
  };

  return handleLogout;
}
```

---

## Integration Points

### 1. PropertyCard.jsx - Add Heart Icon

```jsx
import { Heart } from "lucide-react";
import { useWishlist } from "@/context/WishlistContext";
import { WishlistSelectionModal } from "@/components/Wishlist";

function PropertyCard({ property }) {
  const [showWishlistModal, setShowWishlistModal] = useState(false);
  const { isPropertySaved, addProperty } = useWishlist();

  const isSaved = isPropertySaved(property.id);

  const handleSaveClick = () => {
    setShowWishlistModal(true);
  };

  const handleWishlistSelect = async (wishlistId) => {
    await addProperty(wishlistId, property.id);
  };

  return (
    <>
      <button
        onClick={handleSaveClick}
        className={`p-2 rounded-full transition-all ${
          isSaved
            ? "bg-red-50 text-red-500"
            : "bg-gray-100 text-gray-400 hover:text-red-500"
        }`}
      >
        <Heart size={20} fill={isSaved ? "currentColor" : "none"} />
      </button>

      <WishlistSelectionModal
        isOpen={showWishlistModal}
        onClose={() => setShowWishlistModal(false)}
        onSelect={handleWishlistSelect}
        propertyId={property.id}
      />
    </>
  );
}
```

### 2. Navbar.jsx - Add Wishlist Badge

```jsx
import { Heart } from "lucide-react";
import { useWishlist } from "@/context/WishlistContext";
import { SavedPropertiesModal } from "@/components/Wishlist";

function Navbar() {
  const [showSavedModal, setShowSavedModal] = useState(false);
  const { getTotalCount } = useWishlist();

  const totalCount = getTotalCount();

  return (
    <nav>
      {/* ... existing navbar content ... */}

      <button onClick={() => setShowSavedModal(true)} className="relative">
        <Heart size={20} />
        {totalCount > 0 && (
          <span className="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
            {totalCount}
          </span>
        )}
      </button>

      <SavedPropertiesModal
        isOpen={showSavedModal}
        onClose={() => setShowSavedModal(false)}
      />
    </nav>
  );
}
```

### 3. Wrap App with Providers

In `src/App.jsx` or `src/main.jsx`:

```jsx
import { AuthProvider } from "@/context/AuthContext";
import { WishlistProvider } from "@/context/WishlistContext";

function App() {
  return (
    <AuthProvider>
      <WishlistProvider>{/* Your app routes */}</WishlistProvider>
    </AuthProvider>
  );
}
```

---

## API Endpoints Reference

All endpoints are already configured in your backend:

| Function                                 | Endpoint                        | Method | Purpose                          |
| ---------------------------------------- | ------------------------------- | ------ | -------------------------------- |
| `getWishlists()`                         | `/wishlist/fetch_lists.php`     | GET    | Fetch all user wishlists         |
| `createWishlist(name)`                   | `/wishlist/create_list.php`     | POST   | Create new wishlist              |
| `addPropertyToWishlist(id, propId)`      | `/wishlist/add_property.php`    | POST   | Add property to wishlist         |
| `removePropertyFromWishlist(id, propId)` | `/wishlist/remove_property.php` | POST   | Remove property from wishlist    |
| `deleteWishlist(id)`                     | `/wishlist/delete_list.php`     | POST   | Delete entire wishlist           |
| `syncWishlistsFromLocal(wishlists)`      | `/wishlist/sync_from_local.php` | POST   | Sync guest wishlists to database |

---

## localStorage Structure

**Key**: `bhr_wishlists`

```javascript
[
  {
    id: "local_1707663000456",
    list_name: "Summer Vacation",
    properties: [123, 456, 789],
    created_at: "2025-02-12T10:30:00Z",
  },
  {
    id: "local_1707663045123",
    list_name: "Weekend Getaways",
    properties: [101, 102],
    created_at: "2025-02-12T10:35:00Z",
  },
];
```

---

## Database Structure

**wishlists table:**

```sql
CREATE TABLE wishlists (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  list_name VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

**wishlist_properties table:**

```sql
CREATE TABLE wishlist_properties (
  id INT PRIMARY KEY AUTO_INCREMENT,
  wishlist_id INT NOT NULL,
  property_id INT NOT NULL,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (wishlist_id) REFERENCES wishlists(id) ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  UNIQUE KEY unique_property (wishlist_id, property_id)
);
```

---

## Testing Checklist

Once AuthContext is added:

- [ ] Guest can create wishlists (localStorage)
- [ ] Guest wishlists persist on page reload
- [ ] User logs in → wishlists sync to database
- [ ] User can create new wishlists (database)
- [ ] User can add/remove properties
- [ ] User can delete wishlists
- [ ] User logs out → app reverts to clean state
- [ ] Different users see only their wishlists
- [ ] Heart icon shows correct state
- [ ] Navbar badge shows accurate count

---

## Troubleshooting

### Wishlists not persisting

- Check browser localStorage (DevTools → Application → Storage → Local Storage)
- Verify `bhr_wishlists` key exists
- Check for localStorage quota exceeded errors

### Sync failing on login

- Verify backend `/wishlist/sync_from_local.php` is working
- Check user_id is being passed correctly
- Check database permissions for insert/update

### Properties not loading in SavedPropertiesModal

- Verify property IDs are correct
- Check `/property/view.php` endpoint
- Verify image paths in `getImageUrl()` helper

---

## Notes

- Guest wishlists are device-specific (localStorage)
- Database wishlists are user-specific
- Sync is one-way: localStorage → database (not reverse)
- After sync, localStorage is cleared
- Properties are referenced by ID only (not stored as objects in localStorage)

---

**Last Updated**: February 12, 2026
**Status**: Ready for AuthContext integration
