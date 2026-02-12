import { createContext, useContext, useState, useEffect } from "react";
import { axiosClient } from "@/api";

const AuthContext = createContext();

export function AuthProvider({ children }) {
  const [isLoggedIn, setIsLoggedIn] = useState(false);
  const [userRole, setUserRole] = useState(null); // 'guest', 'host', 'admin'
  const [user, setUser] = useState(null);
  const [isLoading, setIsLoading] = useState(true);

  // Check if user is logged in on mount
  useEffect(() => {
    const checkAuth = async () => {
      try {
        const storedAuth = localStorage.getItem("bhr_auth");
        if (storedAuth) {
          const auth = JSON.parse(storedAuth);
          setIsLoggedIn(true);
          setUserRole(auth.role);
          setUser(auth.user);
        }
      } catch (error) {
        console.error("Auth check error:", error);
        localStorage.removeItem("bhr_auth");
      } finally {
        setIsLoading(false);
      }
    };

    checkAuth();
  }, []);

  const login = (role, userData) => {
    setIsLoggedIn(true);
    setUserRole(role);
    const userWithId = {
      ...userData,
      id: userData.user_id || userData.id,
    };
    setUser(userWithId);
    localStorage.setItem(
      "bhr_auth",
      JSON.stringify({
        role,
        user: userWithId,
        timestamp: Date.now(),
      }),
    );
  };

  const logout = async () => {
    try {
      // Call backend logout endpoint
      await axiosClient.post("/logout.php");
    } catch (error) {
      console.error("Logout error:", error);
    } finally {
      setIsLoggedIn(false);
      setUserRole(null);
      setUser(null);
      localStorage.removeItem("bhr_auth");
      sessionStorage.clear();
    }
  };

  const value = {
    isLoggedIn,
    userRole,
    user,
    isLoading,
    login,
    logout,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used within AuthProvider");
  }
  return context;
}
