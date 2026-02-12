import { motion } from "framer-motion";
import { useNavigate } from "react-router-dom";

const regions = [
  {
    id: 1,
    name: "Queenstown & Wanaka",
    count: 12,
    image:
      "https://images.unsplash.com/photo-1684026037108-c6dbcac41bb6?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxxdWVlbnN0b3duJTIwd2FuYWthJTIwbmV3JTIwemVhbGFuZHxlbnwxfHx8fDE3NzA3MzkxOTd8MA&ixlib=rb-4.1.0&q=80&w=1080",
    location_lat: -44.27,
    location_long: 169.18,
  },
  {
    id: 2,
    name: "Fiordland",
    count: 5,
    image:
      "https://images.unsplash.com/photo-1713860015791-7d8b946fc19c?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxtaWxmb3JkJTIwc291bmQlMjBmaW9yZGxhbmQlMjBuZXclMjB6ZWFsYW5kfGVufDF8fHx8MTc3MDczOTE5Nnww&ixlib=rb-4.1.0&q=80&w=1080",
    location_lat: -44.97,
    location_long: 168.09,
  },
  {
    id: 3,
    name: "Canterbury",
    count: 8,
    image:
      "https://images.unsplash.com/photo-1688660943044-ad12f7265d2d?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxsYWtlJTIwdGVrYXBvJTIwbmV3JTIwemVhbGFuZHxlbnwxfHx8fDE3NzA3MzkxOTh8MA&ixlib=rb-4.1.0&q=80&w=1080",
    location_lat: -43.59,
    location_long: 172.64,
  },
  {
    id: 4,
    name: "Hawke's Bay",
    count: 9,
    image:
      "https://images.unsplash.com/photo-1681181753416-0cee566156b4?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxoYXdrZXMlMjBiYXklMjB2aW5leWFyZCUyMG5ldyUyMHplYWxhbmR8ZW58MXx8fHwxNzcwNzM5MTk4fDA&ixlib=rb-4.1.0&q=80&w=1080",
    location_lat: -39.64,
    location_long: 176.90,
  },
  {
    id: 5,
    name: "Northland",
    count: 7,
    image:
      "https://images.unsplash.com/photo-1593210563043-6bec3f4bebee?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxub3J0aGxhbmQlMjBiYXklMjBpc2xhbmRzJTIwbmV3JTIwemVhbGFuZHxlbnwxfHx8fDE3NzA3MzkyMDB8MA&ixlib=rb-4.1.0&q=80&w=1080",
    location_lat: -35.00,
    location_long: 173.96,
  },
  {
    id: 6,
    name: "Bay of Plenty",
    count: 6,
    image:
      "https://images.unsplash.com/photo-1635923954923-37ff3c7a01b0?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxuZXclMjB6ZWFsYW5kJTIwY29hc3RhbCUyMGNsaWZmJTIwYmVhY2h8ZW58MXx8fHwxNzcwNzM5MTk3fDA&ixlib=rb-4.1.0&q=80&w=1080",
    location_lat: -37.87,
    location_long: 176.26,
  },
];

function RegionCard({ region, onRegionClick }) {
  return (
    <motion.div
      initial={{ opacity: 0, y: 30 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      transition={{ duration: 0.5, ease: "easeOut" }}
      className="group cursor-pointer relative overflow-hidden rounded-[1.75rem] aspect-[3/4]"
      onClick={() => onRegionClick(region)}
    >
      <img
        src={region.image}
        alt={region.name}
        className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
      />
      <div className="absolute inset-0 bg-gradient-to-t from-[var(--deep-forest)] via-[var(--deep-forest)]/50 to-transparent opacity-80"></div>
      <div className="absolute bottom-0 left-0 right-0 p-8 text-[var(--alpine-mist)]">
        <h3
          className="text-2xl mb-2"
          style={{ fontFamily: "var(--font-serif)" }}
        >
          {region.name}
        </h3>
        <p className="text-sm opacity-90 tracking-wide">
          {region.count} properties
        </p>
      </div>
    </motion.div>
  );
}

export default function RegionalDestinations() {
  const navigate = useNavigate();

  const handleRegionClick = (region) => {
    // Save region location to localStorage
    const selectedLocation = {
      location_name: region.name,
      location_lat: region.location_lat,
      location_long: region.location_long,
    };
    localStorage.setItem("selectedLocation", JSON.stringify(selectedLocation));

    // Navigate to listings page
    navigate("/listings");
  };

  return (
    <section
      id="destinations"
      className="py-32 px-6 lg:px-12 bg-[var(--warm-sand)] dark:bg-[var(--deep-forest)] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
    >
      <div className="max-w-[1400px] mx-auto">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6, ease: "easeOut" }}
          className="text-center mb-20"
        >
          <h2
            className="text-4xl md:text-5xl mb-6"
            style={{ fontFamily: "var(--font-serif)" }}
          >
            Discover New Zealand
          </h2>
          <p className="text-lg opacity-80 max-w-2xl mx-auto leading-relaxed">
            From alpine peaks to coastal shores, explore stays across our finest
            regions.
          </p>
        </motion.div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
          {regions.map((region) => (
            <RegionCard key={region.id} region={region} onRegionClick={handleRegionClick} />
          ))}
        </div>
      </div>
    </section>
  );
}
