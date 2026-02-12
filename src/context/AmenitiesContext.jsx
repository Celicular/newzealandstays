import { createContext, useContext, useState, useEffect } from "react";

const AmenitiesContext = createContext();

export function AmenitiesProvider({ children }) {
  const [amenities, setAmenities] = useState([]);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    const fetchAmenities = async () => {
      // Check if amenities already loaded in sessionStorage
      const cachedAmenities = sessionStorage.getItem("amenitiesData");
      if (cachedAmenities) {
        try {
          setAmenities(JSON.parse(cachedAmenities));
          return;
        } catch (e) {
          console.error("Error parsing cached amenities:", e);
        }
      }

      setIsLoading(true);
      setError(null);

      try {
        const response = await fetch(
          "https://bookholidayrental.com/api/amenities/list.php"
        );
        const data = await response.json();

        if (data.success && Array.isArray(data.data.amenities)) {
          setAmenities(data.data.amenities);
          // Cache in sessionStorage for the page session
          sessionStorage.setItem(
            "amenitiesData",
            JSON.stringify(data.data.amenities)
          );
        } else {
          setError("Failed to fetch amenities");
        }
      } catch (err) {
        console.error("Error fetching amenities:", err);
        setError(err.message);
      } finally {
        setIsLoading(false);
      }
    };

    fetchAmenities();
  }, []);

  return (
    <AmenitiesContext.Provider value={{ amenities, isLoading, error }}>
      {children}
    </AmenitiesContext.Provider>
  );
}

export function useAmenities() {
  const context = useContext(AmenitiesContext);
  if (!context) {
    throw new Error("useAmenities must be used within an AmenitiesProvider");
  }
  return context;
}
