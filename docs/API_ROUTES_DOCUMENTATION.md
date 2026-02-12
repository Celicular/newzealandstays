# API Routes Documentation

**Base URL:** `https://bookholidayrental.com`  
**File Location:** `src/utils/client.js`

---

## Table of Contents
1. [Property APIs](#property-apis)
2. [Event APIs](#event-apis)
3. [Authentication APIs](#authentication-apis)
4. [Wishlist APIs](#wishlist-apis)
5. [User Profile APIs](#user-profile-apis)
6. [Booking APIs](#booking-apis)
7. [Property Management APIs](#property-management-apis)
8. [Property Extras APIs](#property-extras-apis)
9. [Review APIs](#review-apis)
10. [Settings APIs](#settings-apis)
11. [Amenities APIs](#amenities-apis)
12. [Admin APIs](#admin-apis)
13. [Generic HTTP Methods](#generic-http-methods)

---

## Property APIs

### 1. **Get Properties List**
- **Method:** GET
- **Endpoint:** `/api/property/view.php`
- **Function:** `getProperties(params)`
- **Description:** Fetches a list of properties with pagination and filtering support
- **Parameters:**
  - `list: 1` (default)
  - `limit: 8` (default, number of properties to return)
  - Additional filter params can be passed
- **Returns:** Array of property objects with basic info
- **Usage:** Featured properties carousel, property listings page

### 2. **Get Property Details**
- **Method:** GET
- **Endpoint:** `/api/property/view.php?id={propertyId}`
- **Function:** `getPropertyDetail(propertyId)`
- **Description:** Fetches detailed information for a single property
- **Parameters:**
  - `propertyId` - The property ID
- **Returns:** Single property object with all details, amenities, images, etc.
- **Usage:** Property detail page

### 3. **Get Multiple Properties Details**
- **Method:** POST
- **Endpoint:** `/api/property/get-by-ids.php`
- **Function:** `getPropertiesDetails(propertyIds)`
- **Description:** Fetches details for multiple properties in a single request
- **Parameters:**
  - `property_ids` - Array of property IDs
- **Returns:** Array of property objects
- **Usage:** Batch loading properties when user saves multiple favorites

### 4. **Get Relevant/Similar Properties**
- **Method:** GET
- **Endpoint:** `/api/property/relevant.php?property_id={id}&limit={limit}`
- **Function:** `getRelevantProperties(propertyId, limit)`
- **Description:** Fetches properties similar to the specified property
- **Parameters:**
  - `propertyId` - Base property ID to find similar ones
  - `limit` - Number of properties to return (default: 4)
- **Returns:** Array of similar property objects
- **Usage:** "You might also like" section on property detail page

### 5. **Get Properties by Host**
- **Method:** GET
- **Endpoint:** `/api/property/by-host.php?host_id={id}&limit={limit}&exclude_property_id={id}`
- **Function:** `getHostProperties(hostId, limit, excludePropertyId)`
- **Description:** Fetches properties owned by a specific host
- **Parameters:**
  - `hostId` - Host/Owner ID
  - `limit` - Number of properties (default: 2)
  - `excludePropertyId` - Property ID to exclude from results (default: 0)
- **Returns:** Array of host's properties
- **Usage:** Host profile page showing their other listings

### 6. **Get All Host Properties**
- **Method:** GET
- **Endpoint:** `/api/property/list.php?host_id={hostId}`
- **Function:** `getHostAllProperties(hostId)`
- **Description:** Fetches ALL properties for a specific host (no limit)
- **Parameters:**
  - `hostId` - Host/Owner ID
- **Returns:** Complete array of host's properties
- **Usage:** Host dashboard property management

### 7. **Get Filtered Properties (Advanced)**
- **Method:** POST
- **Endpoint:** `/api/property/advanced-filter.php`
- **Function:** `getFilteredProperties(filterParams)`
- **Description:** Fetches properties with complex filtering criteria
- **Parameters:** filterParams object containing:
  - Location, price range, amenities, guest count, dates, etc.
- **Returns:** Filtered array of property objects
- **Usage:** Advanced search/filter functionality on listings page

### 8. **Delete Property**
- **Method:** POST
- **Endpoint:** `/api/property/delete.php`
- **Function:** `deleteProperty(propertyId)`
- **Description:** Permanently deletes a property listing
- **Parameters:**
  - `id` - Property ID to delete
- **Returns:** Success/failure response
- **Usage:** Host removes a property from platform

---

## Event APIs

### 1. **Get Events List**
- **Method:** GET
- **Endpoint:** `/api/events/list.php`
- **Function:** `getEvents()`
- **Description:** Fetches all available exclusive events and experiences
- **Parameters:** None
- **Returns:** Array of event objects with details (name, date, location, image, attendees)
- **Usage:** Exclusive Events section on homepage, events carousel

---

## Authentication APIs

### 1. **Login User**
- **Method:** POST
- **Endpoint:** `/api/login.php`
- **Function:** `login(email, password, login_type)`
- **Description:** Authenticates user and creates session
- **Parameters:**
  - `email` - User email address
  - `password` - User password
  - `login_type` - Type of user ("guest" or "host")
- **Returns:** User object with session info
- **Usage:** Login page for guests and hosts

### 2. **Register User (Step 1)**
- **Method:** POST
- **Endpoint:** `/api/register.php`
- **Function:** `register(email, password, confirmPassword, full_name, signup_type)`
- **Description:** Initial user registration step
- **Parameters:**
  - `email` - Email address
  - `password` - Password
  - `confirmPassword` - Password confirmation
  - `full_name` - User's full name
  - `signup_type` - "guest" or "host"
- **Returns:** User object with user_id, signals need for OTP verification
- **Usage:** Registration form step 1

### 3. **Verify OTP (Step 2)**
- **Method:** POST
- **Endpoint:** `/api/verify-otp.php`
- **Function:** `verifyOtp(user_id, otp, isVerified)`
- **Description:** Verifies OTP sent to user's email
- **Parameters:**
  - `user_id` - User ID from registration
  - `otp` - OTP code from email
  - `isVerified` - Boolean flag (default: true)
- **Returns:** Verification status
- **Usage:** Registration form step 2 - OTP verification

### 4. **Resend OTP**
- **Method:** POST
- **Endpoint:** `/api/resend-otp.php`
- **Function:** `resendOtp(user_id)`
- **Description:** Resends OTP to user's email if first one expired
- **Parameters:**
  - `user_id` - User ID
- **Returns:** Success response with new OTP sent
- **Usage:** "Resend OTP" button on registration page

### 5. **Complete Registration (Step 3)**
- **Method:** POST
- **Endpoint:** `/api/auth/complete-registration.php`
- **Function:** `completeRegistration(data)`
- **Description:** Final registration step - completes user setup
- **Parameters:** data object with additional user details
- **Returns:** Complete user profile object
- **Usage:** Registration form step 3 - complete setup

### 6. **Logout User**
- **Method:** POST
- **Endpoint:** `/api/logout.php`
- **Function:** `logout()`
- **Description:** Logs out current user and destroys session
- **Parameters:** None
- **Returns:** Success response
- **Usage:** Logout button in navbar

---

## Wishlist APIs

### 1. **Get All Wishlists**
- **Method:** GET
- **Endpoint:** `/api/wishlist/fetch_lists.php`
- **Function:** `getWishlists()`
- **Description:** Fetches all saved wishlists for logged-in user
- **Parameters:** None
- **Returns:** Array of wishlist objects with their properties
- **Usage:** Wishlist modal, wishlist management page

### 2. **Create Wishlist**
- **Method:** POST
- **Endpoint:** `/api/wishlist/create_list.php`
- **Function:** `createWishlist(list_name)`
- **Description:** Creates a new empty wishlist
- **Parameters:**
  - `list_name` - Name of the new wishlist (e.g., "Summer Vacation")
- **Returns:** New wishlist object with ID
- **Usage:** Create new wishlist feature

### 3. **Add Property to Wishlist**
- **Method:** POST
- **Endpoint:** `/api/wishlist/add_property.php`
- **Function:** `addPropertyToWishlist(wishlist_id, property_id)`
- **Description:** Adds a property to an existing wishlist
- **Parameters:**
  - `wishlist_id` - ID of target wishlist
  - `property_id` - ID of property to add
- **Returns:** Updated wishlist object
- **Usage:** Heart/favorite button on property cards

### 4. **Remove Property from Wishlist**
- **Method:** POST
- **Endpoint:** `/api/wishlist/remove_property.php`
- **Function:** `removePropertyFromWishlist(wishlist_id, property_id)`
- **Description:** Removes a property from a wishlist
- **Parameters:**
  - `wishlist_id` - ID of wishlist
  - `property_id` - ID of property to remove
- **Returns:** Updated wishlist object
- **Usage:** Unfavorite property

### 5. **Delete Wishlist**
- **Method:** POST
- **Endpoint:** `/api/wishlist/delete_list.php`
- **Function:** `deleteWishlist(wishlist_id)`
- **Description:** Permanently deletes an entire wishlist
- **Parameters:**
  - `wishlist_id` - ID of wishlist to delete
- **Returns:** Success response
- **Usage:** Delete wishlist option

### 6. **Sync Local Wishlists**
- **Method:** POST
- **Endpoint:** `/api/wishlist/sync_from_local.php`
- **Function:** `syncWishlistsFromLocal(wishlists)`
- **Description:** Syncs wishlists stored in localStorage to server
- **Parameters:**
  - `wishlists` - Array of local wishlist data
- **Returns:** Updated server wishlists
- **Usage:** Syncs guest wishlist (stored locally) when they log in

---

## User Profile APIs

### 1. **Get User Profile**
- **Method:** GET
- **Endpoint:** `/api/auth/get-profile.php?id={userId}&guest=true`
- **Function:** `getUserProfile(userId)`
- **Description:** Fetches user profile information
- **Parameters:**
  - `userId` - User ID
  - `guest` - Boolean flag (true for guest profiles)
- **Returns:** User profile object (name, email, phone, avatar, bio, etc.)
- **Usage:** User account settings page

### 2. **Get Host Profile**
- **Method:** GET
- **Endpoint:** `/api/auth/get-profile.php?id={hostId}`
- **Function:** `getHostProfile(hostId)`
- **Description:** Fetches host/owner profile information
- **Parameters:**
  - `hostId` - Host user ID
- **Returns:** Host profile object with properties count, reviews, etc.
- **Usage:** Host profile card on property detail page

### 3. **Update Guest Details**
- **Method:** POST
- **Endpoint:** `/api/auth/update-guest-details.php`
- **Function:** `updateGuestDetails(guestData)`
- **Description:** Updates guest user profile details
- **Parameters:** guestData object containing:
  - `full_name`, `phone`, `email`, `address`, etc.
- **Returns:** Updated guest profile
- **Usage:** Guest edits their profile

---

## Booking APIs

### 1. **Get User's Bookings**
- **Method:** GET
- **Endpoint:** `/api/bookings/list.php`
- **Function:** `getBookings()`
- **Description:** Fetches all bookings for logged-in user
- **Parameters:** None
- **Returns:** Array of booking objects
- **Usage:** My Bookings page, booking history

### 2. **Get Booking Details**
- **Method:** GET
- **Endpoint:** `/api/bookings/detail.php?id={bookingId}`
- **Function:** `getBookingDetail(bookingId)`
- **Description:** Fetches detailed information for a single booking
- **Parameters:**
  - `bookingId` - Booking ID
- **Returns:** Complete booking object with dates, pricing, guest info
- **Usage:** Booking detail page

### 3. **Create Booking**
- **Method:** POST
- **Endpoint:** `/api/bookings/create.php`
- **Function:** `createBooking(bookingData)`
- **Description:** Creates a new booking request
- **Parameters:** bookingData object containing:
  - `property_id`, `check_in`, `check_out`, `guests`, `total_price`, etc.
- **Returns:** Created booking object
- **Usage:** Booking confirmation after user fills booking form

### 4. **Accept Booking (Host)**
- **Method:** POST
- **Endpoint:** `/api/bookings/accept.php`
- **Function:** `acceptBooking(bookingId)`
- **Description:** Host accepts a pending booking request
- **Parameters:**
  - `booking_id` - ID of booking to accept
- **Returns:** Updated booking with status "confirmed"
- **Usage:** Host dashboard booking management

### 5. **Reject Booking (Host)**
- **Method:** POST
- **Endpoint:** `/api/bookings/reject.php`
- **Function:** `rejectBooking(bookingId, reason)`
- **Description:** Host rejects a booking request with optional reason
- **Parameters:**
  - `booking_id` - ID of booking to reject
  - `reason` - Reason for rejection
- **Returns:** Updated booking with status "rejected"
- **Usage:** Host declines booking request

### 6. **Update Booking Payment**
- **Method:** POST
- **Endpoint:** `/api/bookings/update-payment.php`
- **Function:** `updateBookingPayment(bookingId, paymentData)`
- **Description:** Updates payment status/information for a booking
- **Parameters:**
  - `booking_id` - Booking ID
  - `paymentData` - Payment details (amount, method, status, etc.)
- **Returns:** Updated booking object
- **Usage:** Mark payment as received, update transaction info

---

## Property Management APIs

### 1. **Create Property**
- **Method:** POST
- **Endpoint:** `/api/property/create.php`
- **Function:** `createProperty(propertyData)`
- **Description:** Creates a new property listing
- **Parameters:** propertyData object containing:
  - `title`, `description`, `location`, `price`, `bedrooms`, `bathrooms`, `guests`, `amenities`, etc.
- **Returns:** Created property object with ID
- **Usage:** Host creates new listing

### 2. **Update Property**
- **Method:** POST
- **Endpoint:** `/api/property/update.php`
- **Function:** `updateProperty(propertyData)`
- **Description:** Updates existing property details
- **Parameters:** propertyData object (same as create, must include property `id`)
- **Returns:** Updated property object
- **Usage:** Host edits property details

---

## Property Extras APIs

### 1. **Get Property Extras**
- **Method:** GET
- **Endpoint:** `/api/property/get-extras.php?property_id={id}`
- **Function:** `getPropertyExtras(propertyId)`
- **Description:** Fetches additional property data (videos, seasonal pricing, nature features)
- **Parameters:**
  - `propertyId` - Property ID
- **Returns:** Extras object containing videos, pricing variants, special features
- **Usage:** Property detail page loading additional rich media

### 2. **Save Property Extras**
- **Method:** POST
- **Endpoint:** `/api/property/save-extras.php`
- **Function:** `savePropertyExtras(propertyId, extrasData)`
- **Description:** Saves/updates property extras (videos, seasonal pricing, nature features)
- **Parameters:**
  - `property_id` - Property ID
  - `extrasData` - Additional data object (videos, seasonal_pricing, nature_features, etc.)
- **Returns:** Updated extras object
- **Usage:** Host uploads videos, sets seasonal pricing

### 3. **Upload Property Image**
- **Method:** POST
- **Endpoint:** `/api/property/upload-image.php`
- **Function:** `uploadPropertyImage(propertyId, imageData)`
- **Description:** Uploads property image (supports both local files and remote URLs)
- **Parameters:**
  - `property_id` - Property ID
  - `imageData` object:
    - For local files: `{ file: File, isPrimary: bool, altText: string }`
    - For remote: `{ isRemote: true, url: string, name: string }`
- **Returns:** Uploaded image object with URL
- **Usage:** Host uploads property photos

### 4. **Upload Property Video**
- **Method:** POST
- **Endpoint:** `/api/property/upload-video.php`
- **Function:** `uploadPropertyVideo(propertyId, videoData, videoNumber)`
- **Description:** Uploads a property video directly
- **Parameters:**
  - `property_id` - Property ID
  - `videoData` - Object containing video file
  - `videoNumber` - Video slot number (1-4 typically)
- **Returns:** Uploaded video object with URL
- **Usage:** Host uploads property tour video

### 5. **Delete Property Video**
- **Method:** POST
- **Endpoint:** `/api/property/delete-video.php`
- **Function:** `deletePropertyVideo(propertyId, videoNumber)`
- **Description:** Deletes a property video
- **Parameters:**
  - `property_id` - Property ID
  - `video_number` - Video slot to delete
- **Returns:** Success response
- **Usage:** Host removes a video

### 6. **Add Amenity**
- **Method:** POST
- **Endpoint:** `/api/property/add-amenity.php`
- **Function:** `addAmenity(propertyId, amenityId)`
- **Description:** Adds an amenity to a property
- **Parameters:**
  - `property_id` - Property ID
  - `amenity_id` - Amenity ID to add
- **Returns:** Updated property amenities list
- **Usage:** Host adds property amenities (WiFi, Pool, etc.)

### 7. **Remove Amenity**
- **Method:** DELETE
- **Endpoint:** `/api/property/add-amenity.php`
- **Function:** `removeAmenity(propertyId, amenityId)`
- **Description:** Removes an amenity from a property
- **Parameters:**
  - `property_id` - Property ID
  - `amenity_id` - Amenity ID to remove
- **Returns:** Updated property amenities list
- **Usage:** Host removes property amenity

### 8. **Add Landmark**
- **Method:** POST
- **Endpoint:** `/api/property/add-landmark.php`
- **Function:** `addLandmark(propertyId, landmarkData)`
- **Description:** Adds a nearby landmark/POI to property
- **Parameters:**
  - `property_id` - Property ID
  - `landmarkData` object:
    - `name` - Landmark name
    - `description` - Description
    - `distance` - Distance from property
    - `icon_type` - Icon type for display
- **Returns:** Created landmark object
- **Usage:** Host adds nearby attractions

### 9. **Delete Landmark**
- **Method:** POST
- **Endpoint:** `/api/property/delete-landmark.php`
- **Function:** `deleteLandmark(propertyId, landmarkId)`
- **Description:** Removes a landmark from property
- **Parameters:**
  - `property_id` - Property ID
  - `landmark_id` - Landmark ID to delete
- **Returns:** Success response
- **Usage:** Host removes landmark

### 10. **Add Highlight**
- **Method:** POST
- **Endpoint:** `/api/property/add-highlight.php`
- **Function:** `addHighlight(propertyId, highlightData)`
- **Description:** Adds a highlight/feature to property
- **Parameters:**
  - `property_id` - Property ID
  - `highlightData` object:
    - `name`/`title` - Highlight name
    - `description` - Description
    - `icon`/`icon_type` - Icon type
- **Returns:** Created highlight object
- **Usage:** Host adds property highlights (Ocean View, Luxury, etc.)

### 11. **Save Pricing**
- **Method:** POST
- **Endpoint:** `/api/property/save-pricing.php`
- **Function:** `savePricing(propertyId, pricingData)`
- **Description:** Sets property pricing (base and seasonal)
- **Parameters:**
  - `property_id` - Property ID
  - `pricingData` object:
    - `base_price`, `seasonal_prices`, `extra_guest_price`, `cleaning_fee`, etc.
- **Returns:** Updated pricing object
- **Usage:** Host sets and updates property pricing

---

## Review APIs

### 1. **Get Host Reviews**
- **Method:** GET
- **Endpoint:** `/api/property/host-reviews.php?host_id={id}`
- **Function:** `getHostReviews(rating, status)`
- **Description:** Fetches reviews for host's properties with optional filtering
- **Parameters:**
  - `rating` - Filter by star rating (optional)
  - `status` - Filter by review status: approved/rejected/pending (optional)
- **Returns:** Array of review objects
- **Usage:** Host dashboard reviews section

### 2. **Get Review Detail**
- **Method:** GET
- **Endpoint:** `/api/property/review-detail.php?id={reviewId}`
- **Function:** `getReviewDetail(reviewId)`
- **Description:** Fetches detailed information for a single review
- **Parameters:**
  - `reviewId` - Review ID
- **Returns:** Complete review object
- **Usage:** Review detail/preview

### 3. **Add Review**
- **Method:** POST
- **Endpoint:** `/api/property/add-review.php`
- **Function:** `addReview(reviewData)`
- **Description:** Creates a new review for a property
- **Parameters:**
  - `host_id` - Host ID (auto-populated from session)
  - `reviewData` object:
    - `property_id`, `guest_name`, `rating`, `comment`, `stay_date`, etc.
- **Returns:** Created review object
- **Usage:** Guest/reviewer submits review after booking

### 4. **Update Review Data**
- **Method:** POST
- **Endpoint:** `/api/property/update-review.php`
- **Function:** `updateReviewData(reviewId, reviewData)`
- **Description:** Edits review content (guest name, rating, comment)
- **Parameters:**
  - `review_id` - Review ID
  - `reviewData` - Updated review content
- **Returns:** Updated review object
- **Usage:** Host edits guest review details

### 5. **Delete Review**
- **Method:** POST
- **Endpoint:** `/api/property/delete-review.php`
- **Function:** `deleteReview(reviewId)`
- **Description:** Permanently deletes a review
- **Parameters:**
  - `review_id` - Review ID to delete
- **Returns:** Success response
- **Usage:** Host removes a review

### 6. **Get Properties for Review Selection**
- **Method:** GET
- **Endpoint:** `/api/property/list.php?host_id={hostId}&status=approved`
- **Function:** `getPropertiesForReview()`
- **Description:** Fetches approved properties for review selection dropdown
- **Parameters:** Auto-fetches for logged-in host
- **Returns:** Array of host's approved properties
- **Usage:** Review form - property dropdown

### 7. **Update Review Status (Approve/Reject)**
- **Method:** POST
- **Endpoint:** `/api/property/update-review.php`
- **Function:** `updateReview(reviewId, status)`  
**or**  `approveReview(reviewId)` or `rejectReview(reviewId)`
- **Description:** Changes review status to approved or rejected
- **Parameters:**
  - `review_id` - Review ID
  - `status` - "approved" or "rejected"
- **Returns:** Updated review object
- **Usage:** Host approves/rejects pending reviews

---

## Settings APIs

### 1. **Get Host Settings**
- **Method:** GET
- **Endpoint:** `/api/auth/get-profile.php?id={userId}`
- **Function:** `getHostSettings(userId)`
- **Description:** Fetches host profile and settings
- **Parameters:**
  - `userId` - User ID (required)
- **Returns:** Host profile object with all settings
- **Usage:** Host settings page load

### 2. **Update Host Settings**
- **Method:** POST
- **Endpoint:** `/api/auth/update-profile.php`
- **Function:** `updateHostSettings(userId, settingsData, profilePhoto)`
- **Description:** Updates host profile, settings, and social media links
- **Parameters:**
  - `userId` - User ID (required)
  - `settingsData` object:
    - `full_name`, `phone`, `bio`, `show_email`, `instagram`, `facebook`, `youtube`, `twitter`
  - `profilePhoto` - Optional profile photo file
- **Returns:** Updated profile object
- **Usage:** Host updates personal information and social links

### 3. **Change Password**
- **Method:** POST
- **Endpoint:** `/api/auth/change-password.php`
- **Function:** `changePassword(userId, currentPassword, newPassword)`
- **Description:** Changes user password
- **Parameters:**
  - `userId` - User ID (required)
  - `currentPassword` - Current password for verification
  - `newPassword` - New password to set
- **Returns:** Success response
- **Usage:** Settings page password change

### 4. **Delete Account**
- **Method:** POST
- **Endpoint:** `/api/auth/delete-account.php`
- **Function:** `deleteHostAccount(userId)`
- **Description:** Permanently deletes user account
- **Parameters:**
  - `userId` - User ID (required)
- **Returns:** Success response
- **Usage:** Account deletion option in settings

---

## Amenities APIs

### 1. **Get Amenities List**
- **Method:** GET
- **Endpoint:** `/api/amenities/list.php`
- **Function:** `getAmenitiesList()`
- **Description:** Fetches all available amenities for property creation/editing
- **Parameters:** None
- **Returns:** Array of amenity objects (id, name, icon, category)
- **Usage:** Property creation form amenities dropdown

---

## Admin APIs

### 1. **Get Property Detail (Admin View)**
- **Method:** GET
- **Endpoint:** `/api/admin/property-detail.php?id={propertyId}`
- **Function:** `getAdminPropertyDetail(propertyId)`
- **Description:** Fetches complete property details for admin review/approval
- **Parameters:**
  - `propertyId` - Property ID
- **Returns:** Full property object with admin-only fields
- **Usage:** Admin dashboard property review

---

## Generic HTTP Methods

### 1. **Generic GET**
- **Function:** `get(url, config)`
- **Description:** Makes a generic GET request to any endpoint
- **Parameters:**
  - `url` - API endpoint path
  - `config` - Optional axios configuration
- **Usage:** Custom API calls not covered by specific functions

### 2. **Generic POST**
- **Function:** `post(url, data, config)`
- **Description:** Makes a generic POST request to any endpoint
- **Parameters:**
  - `url` - API endpoint path
  - `data` - Request body data
  - `config` - Optional axios configuration
- **Usage:** Custom API calls not covered by specific functions

### 3. **Generic PUT**
- **Function:** `put(url, data, config)`
- **Description:** Makes a generic PUT request to any endpoint
- **Parameters:**
  - `url` - API endpoint path
  - `data` - Request body data
  - `config` - Optional axios configuration
- **Usage:** Custom API calls not covered by specific functions

### 4. **Generic DELETE**
- **Function:** `delete(url, config)`
- **Description:** Makes a generic DELETE request to any endpoint
- **Parameters:**
  - `url` - API endpoint path
  - `config` - Optional axios configuration
- **Usage:** Custom API calls not covered by specific functions

---

## Utility Functions

### **getImageUrl(imagePath, isProfile)**
- **Description:** Constructs proper image URLs from relative or absolute paths
- **Parameters:**
  - `imagePath` - Image path (can be relative, absolute, or full URL)
  - `isProfile` - Boolean for profile vs property images
- **Returns:** Full image URL
- **Usage:** Converting image paths for display in components

---

## Axios Configuration

### **Features:**
- **Base URL:** `https://bookholidayrental.com`
- **Timeout:** 10 seconds
- **Headers:** `Content-Type: application/json`
- **Credentials:** Enabled (cookies sent with requests)
- **Interceptors:** Request/Response error handling configured

---

## Notes

- All API calls return a Promise
- Response structure typically: `{ success: bool, data: {...}, message: "..." }`
- Errors are returned via Promise rejection
- Session/authentication stored in localStorage and cookies
- Host data retrieved from `localStorage.getItem("host_session")` or `localStorage.getItem("hostId")`
