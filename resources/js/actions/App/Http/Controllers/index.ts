import ClothingItemController from './ClothingItemController'
import CalendarController from './CalendarController'
import OutfitSuggestionController from './OutfitSuggestionController'
import ProfileController from './ProfileController'
import Settings from './Settings'

const Controllers = {
    ClothingItemController: Object.assign(ClothingItemController, ClothingItemController),
    CalendarController: Object.assign(CalendarController, CalendarController),
    OutfitSuggestionController: Object.assign(OutfitSuggestionController, OutfitSuggestionController),
    ProfileController: Object.assign(ProfileController, ProfileController),
    Settings: Object.assign(Settings, Settings),
}

export default Controllers