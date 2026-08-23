import { PublicSurveyPage } from "@/features/surveys/presentation/public-survey-page";

export default async function Page({ params }: { params: Promise<{ token: string }> }) {
  const { token } = await params;
  return <PublicSurveyPage token={token} />;
}