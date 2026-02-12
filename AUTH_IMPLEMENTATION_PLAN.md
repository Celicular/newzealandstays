Perfect! I've read the GUEST_USER_CREATION_FLOW.md. Now I understand the complete flow. Let me create the **REVISED IMPLEMENTATION PLAN** for **USER ONLY** with the **3-step registration process**:

---

## **FINAL IMPLEMENTATION PLAN** *(User Only, 3-Step Flow)*

### **Registration Flow Overview**
```
┌──────────────────────┐
│ STEP 1: UserRegister │ → Email + Password + Full Name
├──────────────────────┤
│  Call: api.register()
│  Store: sessionStorage
│  Move: to OTP Modal
└──────────────────────┘
         ↓
┌──────────────────────┐
│ STEP 2: OTPModal     │ → 6-digit OTP verification
├──────────────────────┤
│  Call: api.verifyOtp()
│  Store: sessionStorage still
│  Move: to GuestDetails
└──────────────────────┘
         ↓
┌──────────────────────┐
│ STEP 3: GuestDetails │ → Phone, Address, City, PIN, Country, Bio
├──────────────────────┤
│  Call: api.completeRegistration()
│  Save: localStorage ("auth")
│  Update: AuthContext.login()
│  Sync: syncLocalWishlists()
│  Clear: sessionStorage
│  Redirect: to / (home)
└──────────────────────┘
```

---

## **PHASE 1: Core Auth Context** *(No changes from refs)*

**Create AuthContext.jsx**
- Copy from references (already checked)
- Use existing api from client.js
- Export `useAuth()` hook
- localStorage key: `"bhr_auth"`

---

## **PHASE 2: Three Components**

### **Component 1: UserLogin.jsx**
- Email + Password fields
- Password visibility toggle
- Error display
- Loading state
- "Don't have account?" → switch to register
- **Flow:** Call `api.login(email, password, "guest")` → redirect to "/" or show OTP if unverified

### **Component 2: UserRegister.jsx** *(Step 1)*
- Full Name, Email, Password, Confirm Password
- Password strength meter (visual checklist)
  - ✓ 8+ characters
  - ✓ Uppercase letter
  - ✓ Lowercase letter
  - ✓ Number
- Error handling
- Loading state
- "Already have account?" → switch to login
- **Flow:** 
  - Call `api.register(email, password, confirmPassword, fullName, "guest")`
  - Store in `sessionStorage`: user_id, signup_email, signup_fullName, signup_role
  - Emit `onStepComplete(2)` → Opens OTP Modal

### **Component 3: `src/components/modals/OTPVerificationModal.jsx`** *(Step 2)*
- 6-digit OTP input (auto-focus between fields)
- Countdown timer (60 sec)
- "Resend OTP" button (disabled during countdown)
- Error display
- Loading state
- **Flow:**
  - Call `api.verifyOtp(user_id, otp)`
  - On success: emit `onOTPVerified()` → Opens GuestDetailsModal
  - sessionStorage still holds data from Step 1

### **Component 4: `src/components/modals/GuestDetailsModal.jsx`** *(Step 3 - FINAL)*
- **Required Fields:**
  - Phone (with icon)
  - Address (with icon)
  - City
  - PIN Code (with icon)
  - Country (with icon, maybe dropdown later)
- **Optional Fields:**
  - Bio (textarea)
- Error display
- Loading state
- **Flow:**
  1. Call `api.completeRegistration({phone, address, city, pin_code, country, bio})`
  2. Get user data from `sessionStorage` (user_id, signup_email, signup_fullName, signup_role)
  3. Save to `localStorage` with key `"bhr_auth"`:
     ```javascript
     {
       user_id: 123,
       role: "guest",
       logged_in: true,
       timestamp: Date.now()
     }
     ```
  4. Call `login("guest", {email, name, user_id, role})`
  5. Call `syncLocalWishlists()`
  6. Clear all `sessionStorage` keys
  7. Redirect to `/`

---

## **PHASE 3: Main Auth Container**

**Create `src/components/Auth/UserAuthContainer.jsx`** *(or modal version)*

Two options for you to choose:

**Option A: Modal Auth** (Recommended for your design)
```jsx
<AuthModal 
  isOpen={authModalOpen}
  onClose={handleClose}
  defaultMode="login" // or "register"
/>
```
- Single modal with tabs: LOGIN / REGISTER
- Handles all callbacks internally
- Can open from anywhere
- Consistent with SavedPropertiesModal style

**Option B: Full Page Auth**
- Dedicated `/auth` page
- URL params: `?mode=login` or `?mode=register`
- Larger lateral space for branding

**I recommend Option A (Modal)** for consistency with your modal-heavy design.

---

## **PHASE 4: Integration Points**

### **1. Navbar**
- If NOT logged in:
  - "Sign In" button → opens AuthModal with mode="login"
- If logged in:
  - User dropdown menu:
    - Profile
    - Settings
    - Logout → `await logout()` → clear auth → redirect to "/"

### **2. Update App.jsx**
```jsx
import { AuthProvider } from "@/context/AuthContext";

export default function App() {
  return (
    <AuthProvider>
      <HashRouter>
        {/* rest of app */}
      </HashRouter>
    </AuthProvider>
  );
}
```

### **3. Protected Routes** (if needed later)
```jsx
function PrivateRoute({ children }) {
  const { isLoggedIn } = useAuth();
  if (!isLoggedIn) navigate("/", { replace: true });
  return children;
}
```

### **4. Property Detail Page**
- "Reserve" button checks `isLoggedIn`
- If not: show toast "Login to book this property"
- If yes: proceed with booking flow

### **5. Wishlist Integration** (Already works!)
- After `login()` call, `syncLocalWishlists()` moves guest wishlists to DB

---

## **Color Token Map** *(Light Mode Only)*

Replace all old colors:

```javascript
// OLD → NEW
text-midnight-navy      → text-foreground
text-soft-stone-gray    → text-muted-foreground
text-champagne-gold     → text-accent
bg-white                → bg-background
border-soft-stone-gray  → border-border
bg-red-50               → bg-red-50 (keep red)
text-red-600            → text-red-600 (keep red)
```

For input fields:
```jsx
<input className="
  w-full px-4 py-3 
  rounded-lg 
  border border-border/20 
  bg-background 
  text-foreground 
  placeholder:text-muted-foreground
  focus:outline-none 
  focus:ring-2 
  focus:ring-accent/50 
  focus:border-accent 
  transition-all
" />
```

---

## **Execution Order** *(Start Now)*

1. ✅ **AuthContext.jsx** → context
2. ✅ **UserLogin.jsx** → `src/components/Auth/`
3. ✅ **UserRegister.jsx** → `src/components/Auth/`
4. ✅ **OTPVerificationModal.jsx** → modals
5. ✅ **GuestDetailsModal.jsx** → modals
6. ✅ **UserAuthContainer.jsx** (Modal version) → `src/components/Auth/`
7. ✅ Update **App.jsx** with `<AuthProvider>`
8. ✅ Update **Navbar.jsx** (Sign In button)
9. ✅ Test full registration flow end-to-end

---

## **Step-by-Step Data Flow**

### Example: User "John Doe" registers

**STEP 1:UserRegister**
```
Input: John Doe / john@example.com / password123 / password123
API: POST /api/register.php
Response: { success: true, user_id: 42, role: "guest" }
sessionStorage:
  - user_id: 42
  - signup_email: john@example.com
  - signup_fullName: John Doe
  - signup_role: guest
```

**STEP 2: OTPVerificationModal**
```
Email sent: OTP code to john@example.com
User enters: 123456
API: POST /api/verify-otp.php with user_id=42, otp=123456
Backend: Marks user_id 42 as is_verified=1
Response: { success: true }
sessionStorage: (unchanged, still holds data)
```

**STEP 3: GuestDetailsModal**
```
Input: 
  - Phone: +1 (555) 123-4567
  - Address: 123 Main St
  - City: New York
  - PIN: 10001
  - Country: USA

API: POST /api/auth/complete-registration.php with all fields
Backend: Saves to guest_details table
Response: { success: true }

Frontend:
  1. localStorage.setItem("bhr_auth", JSON.stringify({
       user_id: 42,
       role: "guest",
       logged_in: true,
       timestamp: Date.now()
     }))
  
  2. useAuth().login("guest", {
       email: "john@example.com",
       name: "John Doe",
       user_id: 42,
       role: "guest"
     })
     → Sets: isLoggedIn=true, userRole="guest", user={...}
  
  3. await syncLocalWishlists()
     → Moves any saved properties from localStorage to DB
  
  4. sessionStorage.clear()
  
  5. navigate("/")
```

**Result:**
- ✅ User fully registered
- ✅ Email verified
- ✅ Profile complete
- ✅ Logged in globally
- ✅ Can browse, save, book

---

**Ready to start Phase 1 (AuthContext.jsx)?** I'll implement it with proper semantic tokens and the exact flow from your MD file. 🚀