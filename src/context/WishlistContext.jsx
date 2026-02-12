/**
 * WishlistContext - Global Wishlist Management
 * Handles both guest (localStorage) and logged-in user (database) wishlists
 *
 * @TODO: Replace AUTH_PLACEHOLDER with actual useAuth hook once AuthContext is implemented
 *
 * Guest Mode:
 * - Wishlists stored in localStorage
 * - No API calls needed
 * - Data persists across browser sessions
 * - Synced to database on user login
 *
 * Logged-In Mode:
 * - Wishlists stored in MySQL database
 * - All operations via API endpoints
 * - Realtime sync across devices
 * - Merged with guest wishlists on first login
 */

import {
  createContext,
  useContext,
  useState,
  useEffect,
  useCallback,
  useMemo,
} from "react";
import { api } from "@/utils/client";
import { useAuth } from "./AuthContext";
import {
  getLocalWishlists,
  setLocalWishlists,
  clearLocalWishlists,
  isPropertyInWishlist,
  getTotalPropertyCount,
  formatWishlistsForSync,
} from "@/utils/wishlistUtils";

const WishlistContext = createContext();

/**
 * WishlistProvider Component
 * Wrap your app with this provider to enable wishlist functionality
 */
export function WishlistProvider({ children }) {
  // ============ AUTH CONTEXT ============
  const { isLoggedIn: userIsLoggedIn, user } = useAuth();

  // ============ STATE ============
  const [wishlists, setWishlists] = useState([]);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState(null);
  const [hasInitialized, setHasInitialized] = useState(false);

  // ============ INITIALIZATION ============
  /**
   * Initialize wishlists on mount and when auth state changes
   * Checks if user is logged in and loads from database or localStorage accordingly
   */
  useEffect(() => {
    initializeWishlists();
  }, [userIsLoggedIn, user?.id]);

  const initializeWishlists = useCallback(async () => {
    try {
      setIsLoading(true);

      if (userIsLoggedIn && user?.id) {
        // LOGGED-IN MODE: Fetch from database
        await fetchWishlists();
        setHasInitialized(true);
      } else {
        // GUEST MODE: Use localStorage
        const localLists = getLocalWishlists();

        if (localLists.length === 0) {
          // Create default wishlist for new guests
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

        setHasInitialized(true);
      }
    } catch (err) {
      console.error("Error initializing wishlists:", err);
      setError(err.message || "Failed to initialize wishlists");
      setHasInitialized(true);
    } finally {
      setIsLoading(false);
    }
  }, [userIsLoggedIn, user?.id]);

  // ============ FETCH WISHLISTS (DATABASE) ============
  /**
   * Fetch wishlists from database (for logged-in users)
   * Automatically called when user logs in
   */
  const fetchWishlists = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const result = await api.getWishlists();
      if (result.success) {
        setWishlists(result.data || []);
      } else {
        throw new Error(result.message);
      }
    } catch (err) {
      console.error("Error fetching wishlists:", err);
      setError(err.message || "Failed to fetch wishlists");
    } finally {
      setIsLoading(false);
    }
  }, []);

  // ============ ADD PROPERTY TO WISHLIST ============
  /**
   * Add property to a wishlist
   * Works in both guest and logged-in modes
   */
  const addProperty = useCallback(
    async (wishlistId, propertyId) => {
      setError(null);
      try {
        if (userIsLoggedIn) {
          // Database mode: API call
          const result = await api.addPropertyToWishlist(
            wishlistId,
            propertyId,
          );
          if (result.success) {
            // Refresh wishlists after successful add
            await fetchWishlists();
            return { success: true };
          } else {
            throw new Error(result.message);
          }
        } else {
          // localStorage mode: Update local state
          const updated = wishlists.map((list) =>
            list.id === wishlistId
              ? {
                  ...list,
                  properties: list.properties
                    ? [...new Set([...list.properties, propertyId])]
                    : [propertyId],
                }
              : list,
          );
          setWishlists(updated);
          setLocalWishlists(updated);
          return { success: true };
        }
      } catch (err) {
        const msg = err.message || "Failed to add property to wishlist";
        setError(msg);
        return { success: false, message: msg };
      }
    },
    [userIsLoggedIn, wishlists, fetchWishlists],
  );

  // ============ REMOVE PROPERTY FROM WISHLIST ============
  /**
   * Remove property from a wishlist
   */
  const removeProperty = useCallback(
    async (wishlistId, propertyId) => {
      setError(null);
      try {
        if (userIsLoggedIn) {
          // Database mode: API call
          const result = await api.removePropertyFromWishlist(
            wishlistId,
            propertyId,
          );
          if (result.success) {
            // Refresh wishlists after successful remove
            await fetchWishlists();
            return { success: true };
          } else {
            throw new Error(result.message);
          }
        } else {
          // localStorage mode: Update local state
          const updated = wishlists.map((list) =>
            list.id === wishlistId
              ? {
                  ...list,
                  properties: list.properties.filter(
                    (prop) =>
                      Number(
                        typeof prop === "object"
                          ? prop.id || prop.property_id
                          : prop,
                      ) !== Number(propertyId),
                  ),
                }
              : list,
          );
          setWishlists(updated);
          setLocalWishlists(updated);
          return { success: true };
        }
      } catch (err) {
        const msg = err.message || "Failed to remove property from wishlist";
        setError(msg);
        return { success: false, message: msg };
      }
    },
    [userIsLoggedIn, wishlists, fetchWishlists],
  );

  // ============ CREATE WISHLIST ============
  /**
   * Create a new wishlist
   */
  const createWishlist = useCallback(
    async (listName) => {
      setError(null);
      try {
        if (userIsLoggedIn) {
          // Database mode: API call
          const result = await api.createWishlist(listName);
          if (result.success) {
            // Refresh wishlists after successful create
            await fetchWishlists();
            return { success: true, listId: result.listId };
          } else {
            throw new Error(result.message);
          }
        } else {
          // localStorage mode: Create local entry
          const newList = {
            id: `local_${Date.now()}`,
            list_name: listName,
            properties: [],
            created_at: new Date().toISOString(),
          };
          const updated = [...wishlists, newList];
          setWishlists(updated);
          setLocalWishlists(updated);
          return { success: true, listId: newList.id };
        }
      } catch (err) {
        const msg = err.message || "Failed to create wishlist";
        setError(msg);
        return { success: false, message: msg };
      }
    },
    [userIsLoggedIn, wishlists, fetchWishlists],
  );

  // ============ DELETE WISHLIST ============
  /**
   * Delete an entire wishlist
   */
  const deleteWishlist = useCallback(
    async (wishlistId) => {
      setError(null);
      try {
        if (userIsLoggedIn) {
          // Database mode: API call
          const result = await api.deleteWishlist(wishlistId);
          if (result.success) {
            // Refresh wishlists after successful delete
            await fetchWishlists();
            return { success: true };
          } else {
            throw new Error(result.message);
          }
        } else {
          // localStorage mode: Remove from local state
          const updated = wishlists.filter((list) => list.id !== wishlistId);
          setWishlists(updated);
          setLocalWishlists(updated);
          return { success: true };
        }
      } catch (err) {
        const msg = err.message || "Failed to delete wishlist";
        setError(msg);
        return { success: false, message: msg };
      }
    },
    [userIsLoggedIn, wishlists, fetchWishlists],
  );

  // ============ SYNC LOCAL TO DATABASE ============
  /**
   * Sync guest wishlists to database (on user login)
   * Called automatically when user logs in to merge local wishlists with database
   */
  const syncLocalWishlists = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const formatted = formatWishlistsForSync(wishlists);
      const result = await api.syncWishlistsFromLocal(formatted);

      if (result.success) {
        // Clear localStorage after successful sync
        clearLocalWishlists();
        // Fetch fresh wishlists from database
        await fetchWishlists();
        return { success: true };
      } else {
        throw new Error(result.message);
      }
    } catch (err) {
      console.error("Error syncing wishlists:", err);
      setError(err.message || "Failed to sync wishlists");
      return { success: false, message: err.message };
    } finally {
      setIsLoading(false);
    }
  }, [wishlists, fetchWishlists]);

  // ============ HELPER FUNCTIONS ============
  /**
   * Check if property is saved in any wishlist
   */
  const isPropertySaved = useCallback(
    (propertyId) => {
      return wishlists.some((list) => isPropertyInWishlist(list, propertyId));
    },
    [wishlists],
  );

  /**
   * Get total count of all saved properties
   */
  const getTotalCount = useCallback(() => {
    return getTotalPropertyCount(wishlists);
  }, [wishlists]);

  /**
   * Get all wishlists that contain a specific property
   */
  const getWishlistsContainingProperty = useCallback(
    (propertyId) => {
      return wishlists.filter((list) => isPropertyInWishlist(list, propertyId));
    },
    [wishlists],
  );

  // ============ MEMOIZED VALUE ============
  const value = useMemo(
    () => ({
      // State
      wishlists,
      isLoading,
      error,
      isLoggedIn: userIsLoggedIn,
      hasInitialized,

      // Actions
      fetchWishlists,
      addProperty,
      removeProperty,
      createWishlist,
      deleteWishlist,
      syncLocalWishlists,

      // Helpers
      isPropertySaved,
      getTotalCount,
      getWishlistsContainingProperty,
    }),
    [
      wishlists,
      isLoading,
      error,
      userIsLoggedIn,
      hasInitialized,
      fetchWishlists,
      addProperty,
      removeProperty,
      createWishlist,
      deleteWishlist,
      syncLocalWishlists,
      isPropertySaved,
      getTotalCount,
      getWishlistsContainingProperty,
    ],
  );

  return (
    <WishlistContext.Provider value={value}>
      {children}
    </WishlistContext.Provider>
  );
}

// ============ CUSTOM HOOK ============
/**
 * useWishlist Hook
 * Use this hook in components to access wishlist functionality
 *
 * @example
 * const { wishlists, addProperty, isPropertySaved } = useWishlist();
 */
export function useWishlist() {
  const context = useContext(WishlistContext);
  if (!context) {
    throw new Error("useWishlist must be used within WishlistProvider");
  }
  return context;
}
