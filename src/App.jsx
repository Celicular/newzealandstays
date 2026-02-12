import "./App.css";
import { ThemeProvider } from "./context/ThemeContext";
import { CurrencyProvider } from "./context/CurrencyContext";
import { AmenitiesProvider } from "./context/AmenitiesContext";
import { WishlistProvider } from "./context/WishlistContext";
import { AuthProvider } from "./context/AuthContext";
import { HashRouter, Routes, Route } from "react-router-dom";
import HomePage from "./pages/HomePage";
import { ListingsPage } from "./pages/ListingsPage";
import { PropertyDetailPage } from "./pages/PropertyDetailPage";
import AuthPage from "./pages/AuthPage";
import HostWithUsPage from "./pages/HostWithUsPage";
import AboutUsPage from "./pages/AboutUsPage";
import TermsAndConditionsPage from "./pages/TermsAndConditionsPage";
import PrivacyPolicyPage from "./pages/PrivacyPolicyPage";
import ScrollToTop from "./components/ScrollToTop";
import { useEffect } from "react";

function App() {
  // Set default location to New Zealand on app load if not exists
  useEffect(() => {
    const storedLocation = localStorage.getItem("selectedLocation");
    if (!storedLocation) {
      const defaultLocation = {
        location_name: "New Zealand",
        location_lat: -40.9006,
        location_long: 174.886,
      };
      localStorage.setItem("selectedLocation", JSON.stringify(defaultLocation));
    }
  }, []);

  return (
    <ThemeProvider>
      <CurrencyProvider>
        <AmenitiesProvider>
          <AuthProvider>
            <WishlistProvider>
              <HashRouter>
                <ScrollToTop />
                <Routes>
                  <Route path="/" element={<HomePage />} />
                  <Route path="/listings" element={<ListingsPage />} />
                  <Route
                    path="/property/:id"
                    element={<PropertyDetailPage />}
                  />
                  <Route path="/auth" element={<AuthPage />} />
                  <Route path="/host" element={<HostWithUsPage />} />
                  <Route path="/about" element={<AboutUsPage />} />
                  <Route path="/terms" element={<TermsAndConditionsPage />} />
                  <Route path="/privacy" element={<PrivacyPolicyPage />} />
                </Routes>
              </HashRouter>
            </WishlistProvider>
          </AuthProvider>
        </AmenitiesProvider>
      </CurrencyProvider>
    </ThemeProvider>
  );
}

export default App;
