import { createSlice, PayloadAction } from '@reduxjs/toolkit';

interface FormState {
    wcListRender: any;
    wcAddOnFields: any
}

const initialState: FormState = {
    wcListRender: null,
    wcAddOnFields: null
};

const woocommerceSlice = createSlice({
    name: 'wcForm',
    initialState,
    reducers: {
        setWcAddOnFields: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.wcAddOnFields = action.payload; // Directly set the value
        },
        setWcListRender: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.wcListRender = action.payload; // Directly set the value
        },
    },
});

export const { setWcListRender, setWcAddOnFields } = woocommerceSlice.actions;

export default woocommerceSlice.reducer;
