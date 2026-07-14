import { createSlice, PayloadAction } from '@reduxjs/toolkit';

interface ConfigState {
    selectedCRM: any
    editConfig: any;
    listData: any;
    zoho: any;
    salesForce: any;
    selectedProvider: any | null;
    userSyncBucket: 'CRM_DataBucket' | 'Helpdesk_DataBucket';
}

const initialState: ConfigState = {
    selectedCRM: null,
    editConfig: null,
    listData: null,
    zoho: JSON.parse(localStorage.getItem('zohoData') || 'null'),
    salesForce: JSON.parse(localStorage.getItem('salesForceData') || 'null'),
    selectedProvider: null,
    userSyncBucket: 'CRM_DataBucket'
};

const configurationSlice = createSlice({
    name: 'config',
    initialState,
    reducers: {
        setSelectedCRM: (
            state,
            action: PayloadAction<any>
        ) => {
            state.selectedCRM = action.payload;
        },
        setEditConfig: (
            state,
            action: PayloadAction<any>
        ) => {
            state.editConfig = action.payload;
        },
        setListData: (
            state,
            action: PayloadAction<any>
        ) => {
            state.listData = action.payload;
        },
        setZoho: (state, action: PayloadAction<any>) => {
            state.zoho = action.payload;
            localStorage.setItem('zohoData', JSON.stringify(action.payload)); // Store in localStorage
        },
        setSalesForce: (state, action: PayloadAction<any>) => {
            state.salesForce = action.payload;
            localStorage.setItem('salesForceData', JSON.stringify(action.payload)); // Store in localStorage
        },
        setSelectedProvider: (
            state,
            action: PayloadAction<any> // Accept a single value instead of an object
        ) => {
            state.selectedProvider = action.payload; // Directly set the value
        },
        setUserSyncBucket: (state, action: PayloadAction<'CRM_DataBucket' | 'Helpdesk_DataBucket'>) => {
            state.userSyncBucket = action.payload;
        },

    },
});

export const { setSelectedCRM, setEditConfig, setListData, setZoho, setSalesForce, setSelectedProvider, setUserSyncBucket } = configurationSlice.actions;

export default configurationSlice.reducer;
