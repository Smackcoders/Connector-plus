import { createSlice, PayloadAction } from '@reduxjs/toolkit';

interface BucketState {
    bucketValue: any
    bucketRender: any;
    cusDialogOpen: false;
}

const initialState: BucketState = {
    bucketValue: null,
    bucketRender: "List",
    cusDialogOpen: false
};

const dataBucketSlice = createSlice({
    name: 'bucket',
    initialState,
    reducers: {
        setBucketValue: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.bucketValue = action.payload; // Directly set the value
        },
        setBucketRender: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.bucketRender = action.payload; // Directly set the value
        },
        setCusDialogOpen: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.cusDialogOpen = action.payload; // Directly set the value
        },
    },
});

export const { setBucketValue, setBucketRender,setCusDialogOpen } = dataBucketSlice.actions;

export default dataBucketSlice.reducer;
