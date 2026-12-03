import MirrorController from './MirrorController'
import OutfitController from './OutfitController'

const Mirror = {
    MirrorController: Object.assign(MirrorController, MirrorController),
    OutfitController: Object.assign(OutfitController, OutfitController),
}

export default Mirror