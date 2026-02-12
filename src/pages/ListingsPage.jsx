import { useState, useEffect, useRef } from "react";
import Navbar from "../components/Navbar";
import { ListingsSearchBar } from "../components/ListingsSearchBar";
import { MobileSearchBar } from "../components/MobileSearchBar";
import { PropertyGrid } from "../components/PropertyGrid";
import PropertyMap from "../components/PropertyMap";
import Footer from "../components/Footer";
import axios from "axios";

export function ListingsPage() {
  const [properties, setProperties] = useState([]);
  const [isLoading, setIsLoading] = useState(false);
  const [selectedLocation, setSelectedLocation] = useState(null);
  const [filters, setFilters] = useState({});
  const [displayCount, setDisplayCount] = useState(12);
  const [error, setError] = useState(null);
  const mapRef = useRef();

  // Load location from localStorage
  useEffect(() => {
    const location = JSON.parse(localStorage.getItem("selectedLocation"));
    if (location) {
      setSelectedLocation(location);
    } else {
      // Default to New Zealand
      setSelectedLocation({
        location_name: "New Zealand",
        location_lat: -40.9,
        location_long: 174.886,
      });
    }
  }, []);

  // Fetch properties when location or filters change
  const handleSearch = async () => {
    if (!selectedLocation) return;

    setIsLoading(true);
    setError(null);

    try {
      const selectedDates = JSON.parse(localStorage.getItem("selectedDates"));
      const selectedGuests = JSON.parse(localStorage.getItem("selectedGuests"));
      const appliedFilters = JSON.parse(localStorage.getItem("appliedFilters"));

      // Handle both location_lat/location_long and location_latitude/location_longitude
      const lat = selectedLocation.location_lat || selectedLocation.location_latitude;
      const lon = selectedLocation.location_long || selectedLocation.location_longitude;

      const requestData = {
        search_lat: lat,
        search_lon: lon,
        distance: appliedFilters?.distance || 400,
        guests_min: selectedGuests?.adults || 0,
        price_min: appliedFilters?.price_min || 0,
        price_max: appliedFilters?.price_max || 10000,
        bedrooms_min: appliedFilters?.bedrooms_min || 0,
        bathrooms_min: appliedFilters?.bathrooms_min || 0,
        amenities: appliedFilters?.amenities || [],
        property_types: appliedFilters?.property_types || [],
        rating_min: appliedFilters?.rating_min || 0,
        filter_availability: appliedFilters?.filter_availability || false,
        check_in_date: selectedDates?.start || "",
        check_out_date: selectedDates?.end || "",
      };

      const response = await axios.post(
        "https://bookholidayrental.com/api/property/advanced-filter.php",
        requestData
      );

      if (response.data.success && Array.isArray(response.data.data)) {
        setProperties(response.data.data);
      } else {
        console.error("Invalid API response:", response.data);
        setProperties([]);
      }
    } catch (err) {
      console.error("Error fetching properties:", err);
      setError("Failed to fetch properties. Please try again.");
      setProperties([]);
    } finally {
      setIsLoading(false);
    }
  };

  // Initial search on mount
  useEffect(() => {
    if (selectedLocation) {
      handleSearch();
    }
  }, [selectedLocation]);

  const handleFiltersChange = (newFilters) => {
    setFilters(newFilters);
  };

  const handleShowOnMap = (propertyId) => {
    if (mapRef.current) {
      mapRef.current.zoomToProperty?.(propertyId);
    }
  };

  return (
    <div style={{ minHeight: "100vh", backgroundColor: "var(--alpine-mist)" }} className="w-full">
      {/* Navbar with isTransparent={false} */}
      <Navbar isTransparent={false} />

      {/* Page wrapper with navbar spacing */}
      <div className="pt-20" style={{ backgroundColor: "var(--alpine-mist)" }}>
        {/* Search Bar Container */}
        <div className="sticky top-20 z-30 border-b px-4 sm:px-6 lg:px-8 py-6" style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)" }}>
          <div className="max-w-7xl mx-auto">
            <ListingsSearchBar onSearch={handleSearch} onFiltersChange={handleFiltersChange} />
            <MobileSearchBar onSearch={handleSearch} />
          </div>
        </div>

        {/* Main Content */}
        <main className="px-4 sm:px-6 lg:px-8 py-8" style={{ backgroundColor: "var(--alpine-mist)" }}>
          <div className="max-w-7xl mx-auto">
            {/* Error Display */}
            {error && (
              <div className="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg text-red-700 dark:text-red-400">
                {error}
              </div>
            )}

            {/* Grid Layout: Cards on left, Map on right */}
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
              {/* Property Grid - 8 columns on desktop */}
              <div className="lg:col-span-8">
                {/* Results Count */}
                <p className="text-sm text-foreground/60 mb-4">
                  Showing {Math.min(displayCount, properties.length)} out of {properties.length} properties found
                </p>
                
                <PropertyGrid
                  properties={properties}
                  isLoading={isLoading}
                  onShowOnMap={handleShowOnMap}
                  onDisplayCountChange={setDisplayCount}
                />
              </div>

              {/* Property Map - 4 columns on desktop, hidden on mobile */}
              <div className="hidden lg:block lg:col-span-4">
                <div className="sticky top-32 h-screen rounded-3xl overflow-hidden shadow-lg" style={{ borderColor: "var(--soft-stone)", borderWidth: "1px" }}>
                  <PropertyMap
                    ref={mapRef}
                    properties={properties}
                    selectedLocation={selectedLocation}
                  />
                </div>
              </div>
            </div>

            {/* Mobile spacing for bottom search bar */}
            <div className="pb-24 md:pb-0" />
          </div>
        </main>
      </div>

      {/* Footer */}
      <Footer />
    </div>
  );
}
