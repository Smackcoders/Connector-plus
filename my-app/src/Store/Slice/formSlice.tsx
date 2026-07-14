import { createSlice, PayloadAction } from '@reduxjs/toolkit';

interface FormState {
    formData: any
    formRender: any;
    addOnFields: any
}

const initialState: FormState = {
    formData: null,
    formRender: null,
    addOnFields: null
};

const formDataSlice = createSlice({
    name: 'form',
    initialState,
    reducers: {
        setFormData: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.formData = action.payload; // Directly set the value
        },
        setAddOnFields: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.addOnFields = action.payload; // Directly set the value
        },
        setFormRender: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.formRender = action.payload; // Directly set the value
        },
    },
});

export const { setFormData, setFormRender,setAddOnFields } = formDataSlice.actions;

export default formDataSlice.reducer;
