import { PublicSurveyPage } from "@/features/surveys/presentation/public-survey-page";

export default function Page({ params }: { params: { token: string } }) {
  return <PublicSurveyPage token={params.token} />;
}