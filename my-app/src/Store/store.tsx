import { configureStore } from '@reduxjs/toolkit';
import tabReducer from './Slice/layoutSlice';
import formReducer from './Slice/formSlice'
import configurationReducer from './Slice/configurationSlice'
import databucketReducer from './Slice/databucketSlice'
import woocommerceReducer from './Slice/woocommerceSlice'

import notificationReducer from './Slice/notificationSlice'

const store = configureStore({
  reducer: {
    tabs: tabReducer,
    form: formReducer,
    config: configurationReducer,
    bucket: databucketReducer,
    wcForm:woocommerceReducer,
    notification: notificationReducer
  },
});

export default store;
