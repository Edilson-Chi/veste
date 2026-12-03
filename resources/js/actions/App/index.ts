import Http from './Http'
import Mirror from './Mirror'

const App = {
    Http: Object.assign(Http, Http),
    Mirror: Object.assign(Mirror, Mirror),
}

export default App