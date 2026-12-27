import { Armchair, Baby, Bike, BookOpen, Car, Cpu, Dumbbell, Fish, Gem, Gift, Hammer, HeartPulse, House, Lamp, Leaf, Milk, Palette, PawPrint, Shirt, ShoppingBasket, Smartphone, Sofa, Sparkles, Sprout, Tag, Utensils, Watch, Wheat, Wrench } from "@lucide/vue";

/** Icons a category can use. The key is what gets saved in the database. */
export const icons = {
    tag: Tag, cpu: Cpu, phone: Smartphone, shirt: Shirt, basket: ShoppingBasket, sprout: Sprout, wheat: Wheat, leaf: Leaf, milk: Milk, fish: Fish,
    food: Utensils, lamp: Lamp, sofa: Sofa, chair: Armchair, house: House, palette: Palette, sparkles: Sparkles, gem: Gem, watch: Watch, gift: Gift,
    book: BookOpen, hammer: Hammer, wrench: Wrench, baby: Baby, bike: Bike, car: Car, health: HeartPulse, sport: Dumbbell, pet: PawPrint,
};
export const icon = (name) => icons[name] ?? Tag;
